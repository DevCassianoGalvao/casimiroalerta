<?php
declare(strict_types=1);

/*
 * Backup e restauração, em PHP puro (funciona no cPanel e na VPS, sem mysqldump).
 *
 * Cada backup é uma pasta storage/backups/AAAAMMDD-HHMMSS com:
 *   banco.sql.gz   dump completo (estrutura + dados)
 *   fotos.tar.gz   fotos de storage/avisos (opcional)
 *   manifesto.json data, ambiente, migrações, contagem por tabela, SHA-256 de cada arquivo
 * Com 'backup.chave' no config, os arquivos saem cifrados (.enc, libsodium secretstream).
 *
 * Backup no mesmo servidor não protege de perda do servidor: copie a pasta para fora
 * (ver docs/operacao/backup.md).
 */

function backup_pasta(): string
{
    $dir = rtrim((string) (cfg('backup.pasta') ?: APP_ROOT . '/storage/backups'), '/');
    if (!is_dir($dir)) @mkdir($dir, 0750, true);
    return $dir;
}

function backup_chave(): ?string
{
    $b = (string) cfg('backup.chave', '');
    if ($b === '') return null;
    $k = base64_decode($b, true);
    if ($k === false || strlen($k) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES) throw new RuntimeException("'backup.chave' inválida: use 32 bytes em base64.");
    return $k;
}

/** Tabelas do banco (só tabelas, sem views). */
function backup_tabelas(): array
{
    $l = [];
    foreach (db()->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as $r) if ($r[1] === 'BASE TABLE') $l[] = $r[0];
    return $l;
}

/** Grava o dump em $arquivo (gzip). Devolve [tabela => linhas]. */
function backup_dump_sql(string $arquivo): array
{
    $pdo = db();
    $gz = gzopen($arquivo, 'wb6');
    if (!$gz) throw new RuntimeException("Não foi possível gravar $arquivo.");
    $contagem = [];
    gzwrite($gz, "-- Casimiro Alerta: backup do banco em " . agora() . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
    $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
    try {
        foreach (backup_tabelas() as $t) {
            $create = q_row("SHOW CREATE TABLE `$t`")['Create Table'];
            gzwrite($gz, "\nDROP TABLE IF EXISTS `$t`;\n" . $create . ";\n");
            $pk = array_column(array_filter(q_all("SHOW KEYS FROM `$t`"), fn($k) => $k['Key_name'] === 'PRIMARY'), 'Column_name');
            $ordem = $pk ? ' ORDER BY ' . implode(',', array_map(fn($c) => "`$c`", $pk)) : '';
            $n = 0; $lote = 500;
            for ($off = 0; ; $off += $lote) {
                $linhas = q_all("SELECT * FROM `$t`$ordem LIMIT $lote OFFSET $off");
                if (!$linhas) break;
                $cols = '`' . implode('`,`', array_keys($linhas[0])) . '`';
                $vals = [];
                foreach ($linhas as $l) $vals[] = '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $l)) . ')';
                gzwrite($gz, "INSERT INTO `$t` ($cols) VALUES " . implode(',', $vals) . ";\n");
                $n += count($linhas);
                if (count($linhas) < $lote) break;
            }
            $contagem[$t] = $n;
        }
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK'); gzclose($gz); @unlink($arquivo); throw $e;
    }
    gzwrite($gz, "\nSET FOREIGN_KEY_CHECKS=1;\nSET UNIQUE_CHECKS=1;\n");
    gzclose($gz);
    return $contagem;
}

/** Empacota as fotos em tar.gz. Devolve o número de arquivos. */
function backup_fotos(string $destinoTarGz): int
{
    $origem = pasta_fotos();
    $tar = substr($destinoTarGz, 0, -3); // .tar
    @unlink($tar); @unlink($destinoTarGz);
    $ph = new PharData($tar);
    $n = 0;
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($origem, FilesystemIterator::SKIP_DOTS)) as $f) {
        if (!$f->isFile() || str_starts_with($f->getFilename(), '.')) continue;
        $ph->addFile($f->getPathname(), substr($f->getPathname(), strlen($origem) + 1));
        $n++;
    }
    if ($n === 0) $ph->addFromString('.vazio', '');
    $ph->compress(Phar::GZ);
    unset($ph);
    @unlink($tar);
    return $n;
}

/** Cifra (ou decifra) um arquivo em blocos com libsodium secretstream. */
function backup_cifrar_arquivo(string $de, string $para, string $chave): void
{
    $in = fopen($de, 'rb'); $out = fopen($para, 'wb');
    [$estado, $cab] = sodium_crypto_secretstream_xchacha20poly1305_init_push($chave);
    fwrite($out, 'CAB1' . $cab);
    while (!feof($in)) {
        $bloco = fread($in, 65536);
        $tag = feof($in) ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE;
        fwrite($out, sodium_crypto_secretstream_xchacha20poly1305_push($estado, (string) $bloco, '', $tag));
    }
    fclose($in); fclose($out);
}

function backup_decifrar_arquivo(string $de, string $para, string $chave): void
{
    $in = fopen($de, 'rb'); $out = fopen($para, 'wb');
    if (fread($in, 4) !== 'CAB1') throw new RuntimeException('Arquivo cifrado desconhecido: ' . basename($de));
    $estado = sodium_crypto_secretstream_xchacha20poly1305_init_pull(fread($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES), $chave);
    $tam = 65536 + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES;
    $fim = false;
    while (!feof($in) && !$fim) {
        $c = fread($in, $tam);
        if ($c === '' || $c === false) break;
        $r = sodium_crypto_secretstream_xchacha20poly1305_pull($estado, $c);
        if ($r === false) throw new RuntimeException('Não foi possível decifrar ' . basename($de) . ' (chave errada ou arquivo corrompido).');
        [$txt, $tag] = $r;
        fwrite($out, $txt);
        $fim = $tag === SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL;
    }
    fclose($in); fclose($out);
    if (!$fim) throw new RuntimeException('Arquivo cifrado incompleto: ' . basename($de));
}

/**
 * Faz um backup. Devolve o manifesto.
 * $tipo 'diario' (o normal) ou 'crise' (só o banco, de hora em hora enquanto o modo crise está ligado;
 * pasta com sufixo -crise e retenção à parte, para não empurrar os diários para fora).
 */
function backup_criar(?bool $comFotos = null, string $tipo = 'diario'): array
{
    $crise = $tipo === 'crise';
    $comFotos = $crise ? false : ($comFotos ?? (bool) cfg('backup.fotos', true));
    $nome = date('Ymd-His') . ($crise ? '-crise' : '');
    $dir = backup_pasta() . '/' . $nome;
    if (!@mkdir($dir, 0750, true) && !is_dir($dir)) throw new RuntimeException("Não foi possível criar $dir.");
    $chave = backup_chave();
    auditoria_encadear(); // o manifesto guarda o último selo da auditoria (âncora fora do banco)
    $arquivos = [];
    $tabelas = backup_dump_sql("$dir/banco.sql.gz");
    $arquivos[] = 'banco.sql.gz';
    $nFotos = null;
    if ($comFotos) { $nFotos = backup_fotos("$dir/fotos.tar.gz"); $arquivos[] = 'fotos.tar.gz'; }
    $hashes = [];
    foreach ($arquivos as $a) {
        if ($chave) { backup_cifrar_arquivo("$dir/$a", "$dir/$a.enc", $chave); unlink("$dir/$a"); $a .= '.enc'; }
        $hashes[$a] = ['sha256' => hash_file('sha256', "$dir/$a"), 'bytes' => filesize("$dir/$a")];
    }
    $manifesto = [
        'sistema' => cfg('nome'), 'versao' => versao_sistema(), 'tipo' => $crise ? 'crise' : 'diario', 'criado_em' => agora(), 'ambiente' => ambiente(), 'cifrado' => (bool) $chave,
        'migracoes' => array_column(q_all('SELECT versao FROM migracoes ORDER BY versao'), 'versao'),
        'tabelas' => $tabelas, 'fotos' => $nFotos, 'arquivos' => $hashes,
        'laudos' => (int) q_val('SELECT COUNT(*) FROM vistorias WHERE hash IS NOT NULL'),
        'ultimo_laudo' => q_val('SELECT hash FROM vistorias WHERE hash IS NOT NULL ORDER BY selado_em DESC, id DESC LIMIT 1'),
        'ultimo_selo_auditoria' => q_row('SELECT seq, hash FROM auditoria WHERE seq IS NOT NULL ORDER BY seq DESC LIMIT 1') ?: null,
    ];
    file_put_contents("$dir/manifesto.json", json_encode($manifesto, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    meta_set($crise ? 'ultimo_backup_crise' : 'ultimo_backup', agora());
    meta_set($crise ? 'ultimo_backup_crise_pasta' : 'ultimo_backup_pasta', $nome);
    backup_limpar_antigos((int) cfg('backup.manter', 14), (int) cfg('backup.manter_crise', 48));
    $copia = backup_copia_externa($dir);
    return $manifesto + ['pasta' => $dir, 'copia_externa' => $copia];
}

/** Lista os backups (mais novo primeiro). */
function backups_lista(): array
{
    $l = [];
    foreach (glob(backup_pasta() . '/*/manifesto.json') ?: [] as $m) $l[] = ['pasta' => dirname($m), 'nome' => basename(dirname($m))] + (json_decode((string) file_get_contents($m), true) ?: []);
    usort($l, fn($a, $b) => strcmp($b['nome'], $a['nome']));
    return $l;
}

/** Apaga os backups mais antigos: mantém $manter diários e $manterCrise de crise. */
function backup_limpar_antigos(int $manter, int $manterCrise = 48): int
{
    $n = 0;
    $todos = backups_lista();
    $grupos = [
        [array_values(array_filter($todos, fn($b) => preg_match('/^\d{8}-\d{6}$/', $b['nome']))), $manter],
        [array_values(array_filter($todos, fn($b) => preg_match('/^\d{8}-\d{6}-crise$/', $b['nome']))), $manterCrise],
    ];
    foreach ($grupos as [$lista, $max]) {
        foreach (array_slice($lista, max(1, $max)) as $b) {
            foreach (glob($b['pasta'] . '/*') ?: [] as $f) @unlink($f);
            @rmdir($b['pasta']); $n++;
        }
    }
    return $n;
}

/** Confere os arquivos do backup com o manifesto. Devolve a lista de problemas. */
function backup_conferir(string $dir): array
{
    $m = json_decode((string) @file_get_contents("$dir/manifesto.json"), true);
    if (!$m) return ['manifesto.json ausente ou ilegível.'];
    $p = [];
    foreach ($m['arquivos'] ?? [] as $a => $info) {
        if (!is_file("$dir/$a")) { $p[] = "$a não encontrado."; continue; }
        if (!hash_equals($info['sha256'], hash_file('sha256', "$dir/$a"))) $p[] = "$a não confere com o manifesto (corrompido ou alterado).";
    }
    return $p;
}

/** Executa um dump .sql.gz comando a comando (um por linha; CREATE TABLE em várias linhas). */
function backup_importar_sql_gz(string $arquivo): int
{
    $gz = gzopen($arquivo, 'rb');
    $buf = ''; $n = 0;
    while (($linha = gzgets($gz)) !== false) {
        if ($buf === '' && (str_starts_with($linha, '--') || trim($linha) === '')) continue;
        $buf .= $linha;
        if (str_ends_with(rtrim($linha), ';')) { db()->exec($buf); $buf = ''; $n++; }
    }
    gzclose($gz);
    if (trim($buf) !== '') { db()->exec($buf); $n++; }
    return $n;
}

/**
 * Restaura um backup: confere, decifra se preciso, recria o banco e devolve as fotos.
 * Apaga os dados atuais. Quem chama decide se pode (tools/restaurar.php pede confirmação).
 */
function backup_restaurar(string $dir, bool $comFotos, callable $log): array
{
    if ($p = backup_conferir($dir)) throw new RuntimeException("Backup com problema:\n - " . implode("\n - ", $p));
    $m = json_decode((string) file_get_contents("$dir/manifesto.json"), true);
    $tmp = sys_get_temp_dir() . '/casimiro-restaurar-' . bin2hex(random_bytes(4));
    mkdir($tmp, 0700);
    try {
        $arq = function (string $base) use ($dir, $tmp, $m): ?string {
            if (isset($m['arquivos'][$base])) return "$dir/$base";
            if (isset($m['arquivos']["$base.enc"])) {
                $k = backup_chave();
                if (!$k) throw new RuntimeException("O backup está cifrado: configure 'backup.chave' com a mesma chave usada para criá-lo.");
                backup_decifrar_arquivo("$dir/$base.enc", "$tmp/$base", $k);
                return "$tmp/$base";
            }
            return null;
        };
        $log('Restaurando o banco...');
        $sql = $arq('banco.sql.gz');
        if (!$sql) throw new RuntimeException('O backup não tem o banco.');
        $n = backup_importar_sql_gz($sql);
        $log("Banco restaurado ($n comandos).");
        $fotos = 0;
        if ($comFotos && ($tg = $arq('fotos.tar.gz'))) {
            $log('Restaurando as fotos...');
            $ph = new PharData($tg);
            $ph->extractTo(pasta_fotos(), null, true);
            @unlink(pasta_fotos() . '/.vazio');
            $fotos = (int) ($m['fotos'] ?? 0);
            $log("Fotos restauradas ($fotos).");
        }
        $mig = migrar($log);
        $laudos = laudos_conferir_corrente();
        $aud = auditoria_conferir();
        $ancora = $m['ultimo_selo_auditoria'] ?? null;
        if ($ancora && q_val('SELECT hash FROM auditoria WHERE seq=?', [$ancora['seq']]) !== $ancora['hash'])
            $aud['problemas'][] = "auditoria: o último selo do manifesto ({$ancora['seq']}) não confere com o banco restaurado.";
        return ['comandos' => $n, 'fotos' => $fotos, 'migracoes' => count($mig), 'laudos' => $laudos, 'auditoria' => $aud];
    } finally {
        foreach (glob("$tmp/*") ?: [] as $f) @unlink($f);
        @rmdir($tmp);
    }
}

/** Enquanto o modo crise está ligado: backup só do banco a cada hora (backup.intervalo_crise). */
function rotina_backup_crise(): string
{
    if (!cfg('backup.ativo', false)) return 'desligado (backup.ativo)';
    if (empty(crise_estado()['ativo'])) return 'modo crise desligado';
    $m = backup_criar(false, 'crise');
    return 'backup de crise ' . basename($m['pasta']) . ' (' . array_sum($m['tabelas']) . ' linhas' . ($m['cifrado'] ? ', cifrado' : '') . ')';
}

/** Rotina diária do cron. */
function rotina_backup(): string
{
    if (!cfg('backup.ativo', false)) return 'desligado (backup.ativo)';
    $m = backup_criar();
    return 'backup ' . basename($m['pasta']) . ' (' . array_sum($m['tabelas']) . ' linhas' . ($m['fotos'] !== null ? ', ' . $m['fotos'] . ' fotos' : '') . ($m['cifrado'] ? ', cifrado' : '') . ')';
}
