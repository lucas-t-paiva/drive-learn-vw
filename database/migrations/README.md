# Atualizações do banco para a HostGator

Faça um backup antes de importar. No phpMyAdmin, selecione o banco correto e importe os arquivos em ordem crescente:

1. `20260718_001_multimarcas.sql` — estrutura e permissões de marcas/frota multimarcas.
2. `20260718_002_catalogo_tecnico_concorrentes.sql` — famílias, versões e especificações técnicas oficiais de IVECO, Volvo, Mercedes-Benz e Scania.
3. `20260718_003_imagens_oficiais_modelos.sql` — caminhos e fontes das imagens oficiais das famílias e modelos concorrentes.
4. `20260718_004_onibus_eletricos_byd_mercedes.sql` — marca BYD, ônibus elétricos BYD e Mercedes-Benz, imagens e especificações técnicas oficiais.
5. `20260718_005_catalogo_tecnico_comparador.sql` — acesso ao catálogo técnico e comparador para Administrador Master, Administrador da Empresa, Assistência Técnica e Comercial VWCO.
6. `20260718_006_revisao_catalogo_tecnico_entreeixos.sql` — revisão técnica, fichas IVECO Daily separadas, entre-eixos e base normalizada para consultas inteligentes.
7. `20260718_007_notificacoes_acoes_massa.sql` — registro de leitura da central de notificações; as ações em massa de modelos utilizam as tabelas existentes.
8. `20260725_008_modelos_importacao_pesos_reducao.sql` — separa PBT e PBTC, adiciona relação de redução e prepara o cadastro de modelos para importação e exportação.
9. `20260725_009_catalogo_onibus_multimarcas.sql` — adiciona famílias e modelos de ônibus Mercedes-Benz, Volvo, Scania e IVECO BUS, com dados auditados e fichas técnicas oficiais locais.
10. `20260725_010_tipo_veiculo_familias_frotas.sql` — classifica famílias e composições de frota como caminhão ou ônibus e cria os índices usados pelos novos filtros.

11. `20260725_011_lembrar_login.sql` — cria os tokens seguros e revogáveis utilizados pela opção “Lembrar de mim”.
12. `20260725_012_recuperacao_senha_email.sql` — cria os códigos de recuperação de senha com expiração, limite de tentativas e uso único.
13. `20260728_013_vinculos_marcas_videos_usuarios.sql` — vincula vídeos e usuários a uma ou mais marcas e preserva os acessos existentes.
14. `20260728_014_assistente_voz_conhecimento.sql` — adiciona transcrições aos vídeos, histórico de perguntas e respostas reutilizáveis do assistente por voz.
15. `20260729_015_assistente_fontes_acoes_catalogo.sql` — preserva uma cópia das transcrições e especificações efetivamente usadas em cada resposta do assistente.
16. `20260729_016_assistente_consultas_sistema.sql` — habilita fontes analíticas de frota para consultas de clientes, marcas e regiões.
17. `20260729_017_service_desk_relato_setores_sla.sql` — cria a voz do cliente e o Service Desk: relatos confirmados, categorização, setores, equipes, responsáveis, SLA, histórico, soluções, notificações e satisfação.
18. `20260729_018_taxonomia_relato_limites_assistente.sql` — libera os cadastros de categorias mestre e termos de classificação, separa consultas da franquia dos passos locais do Service Desk e cria limites globais ou específicos por empresa.
19. `20260729_019_master_categories_automotivas.sql` — cria a taxonomia detalhada por sistemas do veículo e direciona cada categoria para sua área técnica padrão.
20. `20260729_020_category_terms_automotivos.sql` — alimenta os termos e expressões ponderados usados na classificação local e híbrida dos relatos.
21. `20260729_021_gestao_setores_equipes.sql` — libera o módulo dedicado de setores e equipes para administradores, com cadastro, edição e gestão de integrantes.
22. `20260729_022_corrige_taxonomia_legada.sql` — converte as antigas colunas em inglês de categorias e termos para a estrutura atual, preservando IDs e vínculos; depois de executá-la, reaplique as migrations 019 e 020.
23. `20260730_023_service_desk_prioridades_workflow.sql` — profissionaliza o Service Desk com prioridades P1–P5, SLAs por prioridade, origem veículo/sistema, grupos de incidente e requisição, recorrência com ticket pai, soluções versionadas e protocolos RE/RQ.
24. `20260730_024_service_desk_abertura_anexos_hierarquia.sql` — adiciona abertura manual e rascunhos, anexos de imagem, vídeo, áudio e documentos, além dos perfis Coordenação e Colaborador VWCO com a hierarquia de acesso do Service Desk.
25. `20260731_025_auditoria_tecnica_modelos.sql` — revisa os 143 modelos do catálogo com fontes oficiais, completa PBT, PBTC, CMT, redução, entre-eixos e demais especificações, corrige classificações de caminhão/ônibus e atualiza os vínculos das fichas técnicas locais.
26. `20260731_026_catalogo_onibus_mercedes_completo.sql` — amplia a linha Mercedes-Benz com micro-ônibus, escolar/rural, urbano, fretamento, rodoviário, articulado e superarticulado, usando fichas oficiais atualizadas.
27. `20260827_027_sincronizacao_mercedes_chassis.sql` — sincroniza chassis Mercedes-Benz atuais, complementa especificações e vínculos com documentos técnicos oficiais.
28. `20260916_028_catalogo_onibus_volvo.sql` — atualiza o catálogo de ônibus Volvo, incluindo chassis convencionais e elétricos com documentação pública oficial.
29. `20260916_029_catalogo_onibus_scania.sql` — atualiza a linha de ônibus Scania a diesel, gás e elétrica com famílias, modelos e especificações normalizadas.
30. `20260916_030_catalogo_onibus_iveco.sql` — atualiza a linha IVECO BUS com modelos e especificações técnicas disponíveis nas fontes oficiais.
31. `20261016_031_atualizacao_catalogo_multimarcas.sql` — auditoria incremental de VWCO, Mercedes-Benz, IVECO, BYD, Volvo, Scania e DAF; inclui 18 modelos, complementa o Volvo BZR e vincula novas fichas e imagens oficiais.
32. `20261017_032_segmento_vans_precos_catalogo.sql` — adiciona o segmento Vans, cria o histórico auditável de preços oficiais e cadastra 31 versões Mercedes-Benz, Ford, Renault, Fiat, Peugeot, Citroën e IVECO com especificações, fontes e fichas disponíveis.
33. `20261021_033_benchmark_inteligencia_produto.sql` — cria a estrutura do módulo de Benchmark, incluindo configurações, atributos, observações, evidências, análises e histórico.
34. `20261021_034_benchmark_referencia_vwco.sql` — adiciona a configuração de referência VWCO utilizada no comparador competitivo.
35. `20261024_035_benchmark_seletor_constellation_fh_cofco.sql` — registra o levantamento de campo inicial do seletor de marchas na COFCO.
36. `20261027_036_auditoria_catalogo_oficial.sql` — aplica a auditoria incremental do catálogo oficial multimarcas.
37. `20261027_037_corrige_cadastro_meteor_ultra.sql` — garante o cadastro idempotente do Meteor Ultra na estrutura real do banco.
38. `20261027_038_auditoria_catalogo_segmentos.sql` — complementa lacunas oficiais por marca e segmento.
39. `20261027_039_corrige_benchmark_fh_para_fmx.sql` — corrige a referência Volvo do levantamento de campo de FH 540 para FMX 540.
40. `20261029_040_benchmark_gestao_registros.sql` — identifica a origem manual, importada ou gerada por IA das análises e habilita a gestão rastreável dos registros.

41. `20261119_041_auditoria_fenatran_oficial.sql` — eActros 600 LS 4x2, BYD eT35/eT75 e ficha oficial; preserva a ressalva de disponibilidade comercial da fonte BYD.
42. `20261127_042_solicitacoes_acesso.sql` — fila de solicitações de acesso e revisão em lote.
43. `20261127_043_usuarios_identificadores.sql` — telefone/chapa, índices únicos e nome normalizado de modelos; duplicidades antigas exigem revisão.
44. `20261127_044_catalogo_comparacoes_salvas.sql` — predefinições pessoais do comparador técnico.
45. `20261127_045_modelos_campos_extras.sql` — definições de campos extras dos modelos; valores ficam no JSON de especificações, sem criação de coluna por atributo. Importe antes de usar a configuração dos campos.
46. `20261129_046_auditoria_catalogo_oficial.sql` — variantes Volvo, Mercedes-Benz e IVECO confirmadas em fontes públicas; três versões IVECO ficam inativas até confirmação de venda. Sem novos anexos locais ou preços. Veja a [auditoria de 29/11](../audits/20261129_catalogo_fontes_oficiais.md).
47. `20261202_047_catalogo_sinotruk_sitrak_howo.sql` — cadastra SITRAK e HOWO, com especificações por versão e links de fichas HTML oficiais. Não inclui anexos locais, preços nem concessão de acessos. Veja o [levantamento SINOTRUK e Scania](../audits/20261202_sinotruk_e_fichas_scania.md).
48. `20261202_048_sinotruk_pbtc_cmt_tabela_tecnica.sql` — após a 047, preenche PBTC e CMT nos oito modelos com divergência quando o campo está em branco. Adota o valor da tabela técnica e mantém a observação com o outro valor.
49. `20261207_049_vwco_catalogo_fichas.sql` — revisão das oito linhas VWCO com PDFs atuais; complementa campos vazios e preserva dados existentes. Publique também os PDFs referenciados. Veja a [auditoria VWCO](../audits/20261207_vwco_catalogo.md).
50. `20261214_050_referencias_fipe.sql` — histórico de referências FIPE por ano-modelo/mês, valores usado e zero km, revisão Master e importação CSV sem fornecedor. Não contém preços reais ou fictícios. Veja [operação FIPE](../../docs/desenvolvimento/PRECOS_FIPE.md).

Cada arquivo registra sua versão em `schema_migrations`, mas o registro não substitui verificar estrutura e dados. Não edite migrations já aplicadas sem avaliar os ambientes existentes. A segurança de reexecução varia por arquivo: revise os comandos e teste numa cópia antes de reaplicar. Veja o [guia de banco](../../docs/desenvolvimento/BANCO_DE_DADOS.md).

Documentos técnicos usam `ficha_tecnica`; páginas oficiais de referência também podem usar `outro`. Uma página HTML não deve ser apresentada como PDF de ficha técnica. Preserve a classificação de cada fonte.

Nas atualizações 003 e 004, envie também os arquivos novos de `public/assets/images/modelos` para o mesmo caminho na hospedagem antes de abrir o catálogo.

Na atualização 009, envie também os novos arquivos PDF de `public/assets/documents/modelos` para o mesmo caminho na hospedagem. Os PDFs são fichas técnicas oficiais dos fabricantes; não são manuais.

Na atualização 025, envie novamente a pasta `public/assets/documents/modelos`. A migration não usa CMT como sinônimo de PBTC: quando a fabricante não publica um valor único, o campo recebe uma indicação explícita de “não publicado”, “não se aplica” ou “conforme configuração”.

Na atualização 026, envie os novos PDFs cujo nome começa com `mercedes-` em `public/assets/documents/modelos` e as imagens `mercedes-*-oficial.webp` em `public/assets/images/modelos`. A ficha do O 500 RSD 2438 não foi copiada porque o endereço de PDF publicado pela página oficial estava indisponível na data da auditoria; o modelo foi cadastrado somente com os dados confirmados na página pública.

Na atualização 031, envie os três arquivos com data `20261016` de `public/assets/documents/modelos` e as dez imagens com data `20261016` de `public/assets/images/modelos`. Produtos anunciados para venda futura ou ainda sem homologação brasileira confirmada permanecem inativos.

Na atualização 032, envie os quatro PDFs `*-2026.pdf`/`citroen-jumper-ficha-tecnica.pdf` e as imagens com data `20261017` para as pastas equivalentes. Preços de caminhões e ônibus sem tabela pública oficial aparecem como “Preço oficial não publicado”, nunca como estimativa.

A atualização 004 diferencia no campo `mercado` o BYD D9A e o Mercedes-Benz eO500U disponíveis no Brasil dos BYD B12.b e B13 cadastrados como referências do catálogo internacional.
