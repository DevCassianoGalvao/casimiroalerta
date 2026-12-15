# Dados oficiais: bairros e áreas de risco

Os bairros e as áreas de risco da demonstração são **ilustrativos**. Antes do lançamento, eles precisam ser trocados pelos limites oficiais. A troca é feita em **Painel → Cadastros → Bairros / Áreas de risco → Importar arquivo oficial**. Não é preciso mexer no código.

## De onde vêm os arquivos

| Camada | Onde pedir | Observação |
|---|---|---|
| Bairros | Secretaria de Planejamento / Cadastro Imobiliário da Prefeitura | Se a Prefeitura não tiver limite oficial de bairros, dá para usar os setores ou localidades do IBGE, combinando o resultado com a Defesa Civil. |
| Áreas de risco | Defesa Civil municipal (Plano de Contingência / PMRR) e a setorização de risco do Serviço Geológico do Brasil (SGB, antigo CPRM) | O SGB costuma entregar KMZ ou shapefile, com o grau de risco (alto / muito alto) por setor. |

Confirme com a Defesa Civil qual versão é a vigente e anote no campo **Origem dos dados** (ex.: "SGB/CPRM 2024").

## Formato aceito

- **GeoJSON** (`.geojson`/`.json`), **KML** ou **KMZ** (Google Earth).
- Coordenadas em **graus, WGS84 (EPSG:4326)**. O sistema recusa arquivo em UTM/SIRGAS em metros e explica o motivo.
- Só polígonos. Pontos e linhas são ignorados.
- O nome de cada polígono vem do campo `nome`, `name`, `NM_BAIRRO` ou de outros nomes comuns. Se o arquivo usar outro campo, informe-o em **Campo com o nome**.
- Limite de 15 MB e de 500 polígonos por arquivo. Áreas de tipos diferentes (deslizamento, inundação…) devem ser importadas em arquivos separados, cada uma com o seu tipo.

### Shapefile (`.shp`)
No QGIS: clique com o botão direito na camada → **Exportar → Salvar feições como…** → Formato **GeoJSON** → SRC **EPSG:4326 - WGS 84** → salvar. Se o arquivo tiver muitos pontos, use antes **Vetor → Geometria → Simplificar** (tolerância de 0,00005 grau, mais ou menos 5 m).

## Como a importação funciona

1. Envie o arquivo e confira a **prévia**: o mapa mostra em verde o que é novo e em azul o que vai substituir um limite já cadastrado. Nada é gravado nessa etapa.
2. Nomes iguais aos cadastrados são comparados sem acento e sem diferença de maiúsculas ("BARRA DE SAO JOAO" = "Barra de São João"). Nesse caso, o **limite é trocado** e o bairro continua com o mesmo id, com os avisos, inscritos e alertas.
3. O mesmo nome repetido no arquivo vira um só bairro ou área com várias partes.
4. Ao gravar, marque **conferir os avisos abertos** para recalcular o bairro e a área de risco de cada um. Os encerrados mantêm o que valia na época, a não ser que se use **Recalcular** com "incluir encerrados".
5. Quando há áreas sobrepostas, o aviso fica ligado à de maior grau de risco.
6. Bairros que vieram da demonstração e não existem no arquivo oficial continuam cadastrados. Apague-os na lista se não tiverem uso. O sistema não deixa apagar bairro com aviso, inscrito ou alerta.

Toda importação fica registrada na auditoria.
