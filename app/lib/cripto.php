<?php
declare(strict_types=1);

/**
 * Criptografia de campos sensíveis (libsodium, XSalsa20-Poly1305).
 * A chave fica em app/config.php ('chave_app', 32 bytes em base64). Gere com:
 *   php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
 * Sem a chave, os dados cifrados não podem ser lidos: guarde uma cópia fora do servidor.
 * Valor cifrado começa com "v1:" para permitir troca de esquema no futuro.
 */

function chave_app(): string
{
    static $k = null;
    if ($k !== null) return $k;
    $bin = chave_decodificar((string) cfg('chave_app', ''));
    if ($bin !== null) return $k = $bin;
    if (em_producao()) throw new RuntimeException("Configure 'chave_app' (32 bytes em base64) em app/config.php.");
    // Fora de produção: chave derivada do config para não travar o desenvolvimento. Nunca use em produção.
    return $k = sodium_crypto_generichash('casimiro-alerta-dev|' . json_encode(cfg('db')), '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
}

function chave_decodificar(string $b): ?string
{
    $bin = $b !== '' ? base64_decode($b, true) : false;
    return $bin !== false && strlen($bin) === SODIUM_CRYPTO_SECRETBOX_KEYBYTES ? $bin : null;
}

/**
 * Chave anterior, só durante a troca de chave ('chave_app_anterior' no config).
 * Com ela preenchida, o sistema lê dados cifrados com a chave velha ou a nova; tools/trocar_chave.php
 * recifra tudo com a nova e, no fim, a anterior sai do config. Veja docs/operacao/manual-operacao.md.
 */
function chave_app_anterior(): ?string
{
    static $k = false;
    if ($k !== false) return $k;
    $b = (string) cfg('chave_app_anterior', '');
    if ($b === '') return $k = null;
    $bin = chave_decodificar($b);
    if ($bin === null) throw new RuntimeException("'chave_app_anterior' inválida: use 32 bytes em base64.");
    return $k = $bin;
}

function cifrar(?string $txt): ?string
{
    if ($txt === null || $txt === '') return $txt;
    $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($txt, $nonce, chave_app()));
}

/** Decifra. Valor sem o prefixo "v1:" é devolvido como está (dados antigos ou de demonstração). */
function decifrar(?string $v): ?string
{
    if ($v === null || !str_starts_with($v, 'v1:')) return $v;
    $out = decifrar_com($v, chave_app());
    if ($out === null && ($ant = chave_app_anterior()) !== null) $out = decifrar_com($v, $ant);
    return $out;
}

/** Decifra um valor "v1:" com uma chave específica; null se não abrir. */
function decifrar_com(string $v, string $chave): ?string
{
    if (!str_starts_with($v, 'v1:')) return null;
    $raw = base64_decode(substr($v, 3), true);
    if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) return null;
    $out = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $chave);
    return $out === false ? null : $out;
}

/** Colunas guardadas cifradas, por tabela. */
const CAMPOS_CIFRADOS = [
    'avisos' => ['nome', 'telefone', 'email'],
    'familias' => ['responsavel', 'endereco', 'necessidades', 'telefone'],
    'vulneraveis' => ['nome', 'endereco', 'contato', 'telefone', 'observacao'],
    'pedidos_titular' => ['nome', 'contato', 'descricao', 'resposta'],
];

/** Tudo o que é cifrado com a chave_app, inclusive o que não é dado de morador (para a troca de chave). */
function campos_cifrados_todos(): array
{
    return CAMPOS_CIFRADOS + ['usuarios' => ['totp_segredo']];
}

/**
 * Troca de chave: recifra com a chave atual tudo o que só abre com a anterior.
 * $aplicar = false só conta. Devolve [tabela => ['recifrados' => n, 'ja_na_nova' => n, 'falhas' => n]].
 */
function recifrar_tudo(bool $aplicar): array
{
    $nova = chave_app(); $ant = chave_app_anterior();
    if ($ant === null) throw new RuntimeException("Preencha 'chave_app_anterior' com a chave velha antes de trocar.");
    if (hash_equals($nova, $ant)) throw new RuntimeException("'chave_app' e 'chave_app_anterior' são iguais.");
    $out = [];
    foreach (campos_cifrados_todos() as $tab => $cols) {
        $c = ['recifrados' => 0, 'ja_na_nova' => 0, 'falhas' => 0];
        foreach (q_all('SELECT id, `' . implode('`,`', $cols) . "` FROM `$tab`") as $r) {
            $set = []; $par = [];
            foreach ($cols as $col) {
                $v = $r[$col];
                if ($v === null || !str_starts_with((string) $v, 'v1:')) continue;
                if (decifrar_com((string) $v, $nova) !== null) { $c['ja_na_nova']++; continue; }
                $txt = decifrar_com((string) $v, $ant);
                if ($txt === null) { $c['falhas']++; continue; }
                $set[] = "`$col`=?"; $par[] = cifrar($txt); $c['recifrados']++;
            }
            if ($aplicar && $set) { $par[] = $r['id']; q("UPDATE `$tab` SET " . implode(',', $set) . ' WHERE id=?', $par); }
        }
        $out[$tab] = $c;
    }
    return $out;
}

/** Decifra as colunas sensíveis de uma linha ou de uma lista de linhas da tabela. */
function decifrar_linha(?array $r, string $tabela): ?array
{
    if (!$r) return $r;
    foreach (CAMPOS_CIFRADOS[$tabela] ?? [] as $c) if (array_key_exists($c, $r)) $r[$c] = decifrar($r[$c]);
    return $r;
}
function decifrar_linhas(array $rows, string $tabela): array
{
    return array_map(fn($r) => decifrar_linha($r, $tabela), $rows);
}

/** Cifra os dados pessoais ainda em texto aberto. Devolve quantos registros mudaram por tabela. */
function cifrar_pendentes(): array
{
    $out = [];
    foreach (CAMPOS_CIFRADOS as $tab => $cols) {
        $n = 0;
        foreach (q_all('SELECT id, ' . implode(',', $cols) . " FROM `$tab`") as $r) {
            $set = []; $par = [];
            foreach ($cols as $c) if ($r[$c] !== null && $r[$c] !== '' && !str_starts_with((string) $r[$c], 'v1:')) { $set[] = "`$c`=?"; $par[] = cifrar((string) $r[$c]); }
            if ($set) { $par[] = $r['id']; q("UPDATE `$tab` SET " . implode(',', $set) . ' WHERE id=?', $par); $n++; }
        }
        $out[$tab] = $n;
    }
    return $out;
}
