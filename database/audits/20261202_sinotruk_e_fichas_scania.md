# Fichas oficiais: SINOTRUK Brasil e Scania

Consulta: 02/12/2026. Fontes públicas brasileiras dos fabricantes. A [migration 047](../migrations/20261202_047_catalogo_sinotruk_sitrak_howo.sql) pode ser importada manualmente no phpMyAdmin; este levantamento não altera o banco publicado.

## SINOTRUK Brasil

[SITRAK](https://www.sinotruk.com.br/sitrak) e [HOWO](https://www.sinotruk.com.br/howo) entram como duas marcas do grupo SINOTRUK: três famílias (C7H, 105 Mining Truck e TX) e 13 versões de caminhões. A importação não altera permissões dos usuários.

| Versões | Fonte oficial |
| --- | --- |
| C7H 400 T 4x2 | [Comunicado da linha diesel](https://www.sinotruk.com.br/noticia/sitrak-a-diesel-potencia-e-configuracoes-para-o-transporte-rodoviario). Não foi localizada ficha individual; entram apenas os dados confirmados no comunicado. |
| C7H 460 T 4x2 | [Ficha HTML](https://www.sinotruk.com.br/modelo/sitrak-c7h-460-4x2) |
| C7H 480 T 6x2 e C7H 530 T 6x2 Performance | [Ficha HTML compartilhada](https://www.sinotruk.com.br/modelo/sitrak-c7h-480-6x2) |
| C7H 540 T 6x4 e C7H 580 T 6x4 Performance | [Ficha HTML compartilhada](https://www.sinotruk.com.br/modelo/sitrak-c7h-540-6x4) |
| C7H 530 T 6x2 GNV/GNL e C7H 560 T 6x4 GNV/GNL | [Ficha HTML com quatro colunas](https://www.sinotruk.com.br/modelo/sitrak-c7h-530-6x2-gnv) |
| C7H EV 6x4 T | [Ficha HTML](https://www.sinotruk.com.br/modelo/sitrak-c7h-ev-6x4-100-eletrico) |
| HOWO 105 Mining Truck | [Ficha HTML](https://www.sinotruk.com.br/modelo/howo-105-mining-truck). Veículo fora de estrada. |
| HOWO TX EV 8x4 C | [Ficha HTML](https://www.sinotruk.com.br/modelo/howo-tx-ev-8x4-c) |

Sete páginas técnicas cobrem 12 versões. Não foi localizado PDF público correspondente. As tabelas foram lidas por coluna e agrupamento: por exemplo, o C7H 480 6x2 usa o Sinotruk MC13, enquanto o 530 Performance da mesma página usa o Weichai WP14. Os dados confirmados foram mapeados para os campos do catálogo e para as especificações normalizadas, com URL de origem e data de conferência.

PBT, PBTC e CMT são tratados como medidas distintas. Nos modelos a gás e no HOWO TX EV, o PBTC difere entre a tabela e o destaque da própria página; no C7H 540/580 6x4 e no C7H EV ocorre o mesmo com a CMT. A 047 deixou esses campos em branco. A [migration 048](../migrations/20261202_048_sinotruk_pbtc_cmt_tabela_tecnica.sql) adota o primeiro valor descrito na observação de cada versão, isto é, o valor da respectiva coluna da tabela técnica. O valor publicado no destaque continua registrado em **Observação da fonte** e valores já preenchidos não são substituídos.

| Modelos | Campo | Valor adotado | Destaque da página |
| --- | --- | --- | --- |
| C7H 530 T 6x2 GNV e GNL | PBTC | 59.500 kg | Até 57.000 kg |
| C7H 560 T 6x4 GNV e GNL | PBTC | 75.000 kg | Até 57.000 kg |
| HOWO TX EV 8x4 C | PBTC | 75.000 kg | 45.000 kg |
| C7H 540 T 6x4, 580 T 6x4 Performance e EV 6x4 T | CMT | 100.000 kg | 80.000 kg |

Não foram incluídos preços.

Os cards sem imagem local oferecem **Ver fotos no fabricante** quando há uma página oficial de produto verificada. As páginas compartilhadas podem mostrar fotos da linha, não necessariamente de cada versão. Não houve cópia nem incorporação de imagens: os [termos de uso da SINOTRUK Brasil](https://www.sinotruk.com.br/termos-de-uso) exigem autorização prévia de reprodução. Créditos, fotos de corpo inteiro por versão e condições de publicação podem ser solicitados pelo [canal oficial de contato](https://www.sinotruk.com.br/contato).

## Scania Brasil

PDFs específicos localizados no portal oficial de Soluções Scania:

| Aplicação | Ficha |
| --- | --- |
| Rodoviário diesel | [R 500 e R 560 Super 6x4 — ficha conjunta](https://solucoesscania.com.br/wp-content/uploads/2024/10/Super-R500_R560-6x4-1.pdf) |
| Rodoviário diesel | [R 560 Super 6x4 — ficha individual](https://www.solucoesscania.com.br/wp-content/uploads/2026/10/r560-6x4-super.pdf) |
| Rodoviário diesel | [R 540 Plus 6x4](https://solucoesscania.com.br/wp-content/uploads/2024/10/Plus-R540-6x4-1.pdf) — já referenciada na migration 025. |
| Rodoviário a gás | [R 460 6x2 a gás](https://www.solucoesscania.com.br/wp-content/uploads/2026/10/r460-6x2-a-gas.pdf) |
| Construção | [P 280 XT 6x4](https://solucoesscania.com.br/wp-content/uploads/2024/10/P280-6x4-XT.pdf) |
| Coleta de resíduos a gás | [P 280 XT 6x2/2 a gás](https://www.solucoesscania.com.br/wp-content/uploads/2026/10/p280-6x22-xt-a-gas.pdf) |

O portal também reúne listas de [longas distâncias](https://www.solucoesscania.com.br/especificacoes-tecnicas-caminhoes-longas-distancias/), [semipesados](https://www.solucoesscania.com.br/especificacoes-tecnicas-caminhoes-semipesados/) e [mineração](https://www.solucoesscania.com.br/especificacoes-tecnicas-caminhoes-mineracao/). Não foi possível confirmar PDFs diretos e específicos para todas as configurações listadas, como G 430 4x2, G 460 a gás e S 770 V8. Não foram usados catálogos de família como substitutos, nem alterados os registros existentes da Scania.

Para ônibus, a [página oficial de chassis rodoviários](https://www.scania.com/br/pt/home/products/onibus/chassi-rodoviario/especificacoetecnicas.html) reúne K 320 4x2, K 370 4x2 e 6x2, K 410 6x2, K 450 8x2 e K 500 8x2. Os seis PDFs correspondentes já estão na pasta do projeto, conforme a [migration 029](../migrations/20260916_029_catalogo_onibus_scania.sql).
