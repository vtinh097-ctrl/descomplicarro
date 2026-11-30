# Identidade visual em vídeo — DESCOMPLICARRO

Fonte da verdade: `assets/css/style.css` do site (cores e fontes). Parâmetros numéricos: `config/padrao.json`.

## Cores (somente estas)
| Uso | Cor | Hex |
|---|---|---|
| Texto principal, legendas | Off-white | `#F4F1EA` |
| Contorno de legenda, caixas, cartela, fundo de "encaixar" | Grafite | `#252525` |
| Destaque pontual (1–2 palavras, ponto final do título, barra/fio) | Laranja queimado | `#C65A32` |

O laranja nunca é cor dominante: não preenche caixas, não colore frases inteiras, não aparece em mais de um elemento por vez além da legenda.

## Fontes (arquivos em `assets/fonts/`, licença OFL)
| Família (nome usado no ASS) | Arquivo | Uso |
|---|---|---|
| `Space Grotesk` + negrito | SpaceGrotesk-Bold.ttf | título de gancho, termo, dado, cartela |
| `Space Grotesk Medium` | SpaceGrotesk-Medium.ttf | capítulo N.0X |
| `DM Sans` + negrito | DMSans-Bold.ttf | legendas |
| `DM Sans 14pt SemiBold` | DMSans-SemiBold.ttf | rótulo (nome), rótulo do dado, nota |
| `DM Sans 14pt Medium` | DMSans-Medium.ttf | textos de apoio, CTA |

As fontes são embarcadas no render (`fontsdir`), não dependem do sistema. Instâncias estáticas geradas das fontes variáveis oficiais do Google Fonts.

## Zonas seguras (1080×1920)
Áreas cobertas pela interface do Reels — nada de texto ou informação essencial nelas:
- topo **220 px** (cabeçalho/câmera), base **440 px** (nome, legenda do post, áudio),
- direita **150 px** a partir de y=980 (curtir, comentar, compartilhar), esquerda 60 px.

Valores iniciais conservadores. **Validar no primeiro teste real** com uma captura de tela do Reel publicado em modo privado/rascunho e ajustar em `config/padrao.json`. O QA desenha essas zonas sobre os quadros (`qa_textos_zonas.jpg`).

## Elementos gráficos disponíveis (`projeto.json → graficos`)
| Tipo | Função | Visual |
|---|---|---|
| `titulo` | Fagulha em tela (0–3 s) | Space Grotesk Bold caixa alta, caixa grafite por linha, ponto final laranja, entrada fade + 14 px de subida |
| `termo` | Nome técnico + explicação curta | Termo em caixa grafite + explicação em DM Sans, barra laranja vertical colada |
| `dado` | Número/especificação central | Número grande, fio laranja, rótulo abaixo |
| `rotulo` | Nome de quem fala / da peça | DM Sans SemiBold caixa alta + linha de apoio, fio laranja acima |
| `capitulo` | Bloco N.01, N.02… (vídeos mais longos) | Space Grotesk Medium, "N.0X" em laranja |
| `nota` | Correção ou ressalva em tela | DM Sans em caixa grafite, barra laranja |
| `selo` | Contexto: evento, local, data (ex.: "Encontro de 27 anos · Maverick Clube de Curitiba") | Mesmo desenho do `termo`; entra no plano que MOSTRA o contexto (plano aberto do evento) |
| `comparacao` | Analogia/equivalência em tabela curta ("luz da injeção = febre") | Caixa grafite com fio laranja; cabeçalho de colunas em laranja; esquerda Space Grotesk caixa alta, direita DM Sans, "=" laranja; linhas entram em sequência; corpo 56 (≥50 para ler no celular); entra no momento da conclusão |
| `tag` | Identificação discreta (ex.: "PARCERIA PAGA · @perfil" em publi) | DM Sans ~30, off-white ~80%, fundo grafite translúcido; abaixo dos 220 px do topo |
| `etiqueta` | Selo curto de destaque (ex.: "POUCAS VAGAS") | Space Grotesk caixa alta, fundo laranja, texto off-white; pequeno, perto do rosto sem cobrir a boca |
| `painel` | Card de informação estruturada (curso, CTA final) | Grafite com moldura fina off-white; linhas com fonte/cor/tamanho próprios; logos (PNG) por cima via B-roll `flutuante` com `sobre_textos: true` |
| `cartela` | Virada de bloco ou cobrir imagem inutilizável (ex.: alguém atravessando a lente) sem perder a fala | Tela grafite, frase em Space Grotesk, fio laranja; legenda continua por cima |
| `cartela_final` | Encerramento/CTA | Tela grafite, "ENTENDA. QUESTIONE. DECIDA." empilhado com ponto final laranja, CTA |

`rotulo` aceita `"lado": "direita"` — o nome fica **do lado de quem está sendo nomeado** (em entrevistas, nunca sobre o entrevistador).

**Fotos e documentos como card** (B-roll com `enquadramento.modo: "card"`): a foto entra sobre o vídeo com moldura de papel off-white, sombra grafite e fundo escurecido, com fade + leve subida; a voz e a legenda continuam. `recorte` (frações x, y, w, h) mostra só o trecho que importa (ex.: o anúncio dentro da página do jornal). `girar` (graus, horário) nivela documento fotografado torto; `marcar` (frações x, y, w, h da imagem recortada) desenha um contorno laranja fino no trecho citado (o anúncio, a data). Use para documentos, recortes de jornal, fotos de época — tudo que é prova ou memória da história contada. Entra na palavra que o cita. Cards em sequência (até 0,3 s de intervalo) compartilham o mesmo fundo escurecido; sobrepor 0,25 s faz a troca direta de um documento para o outro. O texto mais importante do documento deve ter pelo menos ~40 px de altura no card — recorte fechado se preciso.

**Regra do usuário (23/11/2026): cards e gráficos não ficam sobre rostos.** Antes de posicionar, medir onde estão os rostos no trecho (quadros da fonte com régua de y) e usar `centro_y`/`altura_max` do card, `y` do título/selo, para ficar no espaço entre o queixo e a legenda (ou acima das cabeças). Conferir na revisão visual quadro a quadro dos cards.

**Objeto flutuante** (B-roll `enquadramento.modo: "flutuante"`): recorte sem fundo (PNG com alfa — fundo removido com rembg, modelo isnet-general-use), com sombra suave abaixo, posicionado pelo `centro` [x, y] e `largura` em px; entra e sai **piscando** (liga 2 quadros, apaga 2, fica). Uso validado: modelos de carro citados na fala, ~300 px de largura (um pouco maior que a mão da apresentadora), 3 s a partir da 1ª sílaba do nome, ao lado da pessoa na altura das mãos; modelos citados em sequência ficam empilhados. **Saída (decisão do usuário, 25/11/2026):** 3 s, mas se o assunto mudar antes (nova categoria, encerramento), o par sai junto na mudança, com mínimo de 1,5 s na tela — o objeto não pode ilustrar o assunto seguinte. Nunca sobre rosto, quadro explicativo ou legenda.

**Regra do usuário (27/11/2026): cards rápidos OU posicionados sem cobrir partes importantes da pessoa (rosto, mãos gesticulando) nem o que ela escreveu no quadro.** Procedimento: medir em quadros da fonte (com régua de x/y) onde estão rosto, mãos e escrita no momento do card; usar o espaço realmente vazio (área em branco do quadro, parede); se o espaço for estreito, usar `comparacao` com `layout: "empilhado"` ou quebrar a explicação do `termo` em linhas (`\n`) e posicioná-lo com `x`; se não houver espaço, mover o card para um momento em que a pessoa não esteja escrevendo (ex.: logo após a conclusão). O lint acusa termo/comparação saindo da margem.

Regras: um gráfico por vez (além da legenda); entrada/saída com fade de 150 ms; nada de bounce, glow, gradiente, 3D, ícone de app, emoji, sticker.

## Capa do Reel (`scripts/capa.py`)
- Quadro real do vídeo que resume a história (pessoa + assunto em cena, gesto expressivo), rostos sempre livres.
- Título = o mesmo do gancho, Space Grotesk Bold caixa alta, caixas grafite, destaque laranja e ponto final laranja; quebra sem palavra fraca no fim da linha (o script reduz o corpo em passos pequenos se a boa quebra não couber).
- Opcional: card do documento-chave (mesmo estilo do vídeo, com marcação), longe de rostos e gestos.
- Todo texto dentro do recorte da **grade do perfil (3:4 central, y 240–1680)** e fora da interface do Reels — o script gera `_grade.jpg` (como aparece no perfil) e `_zonas.jpg`, e avisa se algo sair.
- Entregar 2 variantes quando houver escolha real (ex.: com e sem documento).

## Logos de parceiros (publi)
Só o arquivo oficial (PNG transparente), pequeno, uma vez ("em parceria com"), por cima do card (`sobre_textos: true`, senão fica sob a caixa grafite). Nunca usar as cores do parceiro como cor de tela nem imitar o logotipo; sem arquivo, escrever o nome em DM Sans. Publi: tag "PARCERIA PAGA · @perfil" no gancho e no card final, além do rótulo do Instagram.

## Logotipo (oficial — recebido em 25/11/2026)
Arquivos em `assets/logo/` (PNG transparente, 3000 px):
- `descomplicarro-logo-claro.png` — para fundo ESCURO (usado na capa, sobre a plaquinha grafite);
- `descomplicarro-logo-escuro.png` — para fundo CLARO;
- `descomplicarro-simbolo-claro.png` / `-escuro.png` — só o símbolo (arco), para usos pequenos.
Conjunto: símbolo em arco (grafite/off-white + laranja) + "DESCOMPLICARRO" com D e C em laranja + assinatura
"ENTENDA. QUESTIONE. DECIDA." em cinza. Não redesenhar, recolorir, distorcer nem separar a assinatura sem aprovação.
O quadrado com ponto laranja do cabeçalho do site é placeholder antigo — nunca usar.
Cores medidas no arquivo oficial: grafite #33302C, laranja #C35932, off-white #FAF8EC, cinza #9C978E
(ligeiramente diferentes dos tokens atuais do site/skill — ver decisão pendente em padroes-aprovados.md).

## Enquadramento
- Material vertical: usar inteiro (ampliação 1,0×).
- Material horizontal: recorte 9:16 centrado na pessoa (`enquadramento.x/y`). Em 1080p, isso amplia 1,78× e perde nitidez — o render avisa; preferir gravar vertical ou em 4K.
- Telas, prints e B-roll horizontal que não pode ser cortado: `modo: "encaixar"` (imagem inteira sobre grafite). Nunca fundo desfocado.
