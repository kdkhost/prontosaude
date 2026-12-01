# Pronto Saúde

Sistema web completo para gestão e apresentação institucional de clínicas médicas, laboratórios e redes de saúde. O projeto é composto por um portal público (frontend) e um painel administrativo moderno de alta performance baseado em **AdminLTE 4** (backend), permitindo o gerenciamento dinâmico de todos os conteúdos.

## 🚀 Funcionalidades Principais

### Portal Público (Frontend Moderno & Responsivo - Identidade Visual Pronto Saúde)
- **Design System Tailored da Pronto Saúde (`assets/css/pronto-modern-frontend.css`):**
  - Fidelidade absoluta à paleta oficial da Pronto Saúde: Teal Hospitalar (`#0a6b74`), Dark Teal (`#07474d`), Verde Esmeralda (`#10b981`), Menta (`#87cca4`), Dark Slate (`#071822`) e fundos suaves hospitalares (`#f0f9fa`). Nenhuma dependência de paletas externas.
  - **Suporte Nativo a Logotipos Claro & Escuro com Gestão no Painel:** Upload e controle centralizado em `admin/settings.php` tanto da **Logo Principal** (renderizada em superfícies escuras como navbar teal, rodapé dark slate e sidebar do painel) quanto da **Logo para Tema Escuro** (usada em superfícies claras com tipografia `#0a6b74` e anti-aliasing preservado). Auto-migração transparente da coluna `logo_dark` no banco de dados com fallback automático.
  - **Arquitetura Densa, Funcional e sem Vãos em Branco:** Paddings de seção otimizados (45px a 50px no desktop e 34px no mobile), eliminando espaços ociosos e oferecendo navegação direta, encorpada e de alta conversão.
  - Tipografia moderna **Plus Jakarta Sans** e **Outfit** (Google Fonts) em todos os títulos, textos e elementos de navegação.
- **Topbar Hospitalar & Navbar Oficial Pronto Saúde:**
  - Barra superior em Dark Teal (`#07474d`) com dados de atendimento (horários, telefone, WhatsApp oficial) e botão pílula de Área do Paciente.
  - Barra de navegação em Teal Hospitalar (`#0a6b74`), links em alto contraste branco com hover suave em verde menta (`#87cca4`), dropdowns suspensos com submenus estruturados e botões de chamada de ação (*Especialidades* e *Agendar Consulta* em verde esmeralda).
- **Hero Section de Alto Impacto com Card de Agendamento Rápido em 1 Minuto:**
  - Hero com fundo escuro hospitalar premium (`#071822` / `#0e2b38`), badge brilhante de boas-vindas, chamada persuasiva e bullet points de diferenciais de atendimento.
  - **Card Flutuante de Agendamento em 1 Minuto (`.ps-quick-card`):** Grid interativo com seleção de Especialidade, Unidade Médica, Turno preferencial e direcionamento automático para confirmação via WhatsApp.
- **Seção de Cuidado Preventivo & Diferenciais:**
  - Grid de 3 colunas (`.ps-benefit-card`) com ícones iluminados destacando Atendimento Humanizado, Resultados Online Rápidos e Tecnologia de Ponta.
- **Sobre Nós & Estatísticas de Impacto:**
  - Apresentação institucional com bullet points de diferenciais e cards estatísticos com números em tempo real (+50 Especialistas, 98% Satisfação, +15 Anos de Tradição).
- **Grid Moderno de Serviços & Especialidades (`.ps-service-card-modern`):**
  - Cards com cantos generosos arredondados (`20px`), badges flutuantes de valores "A partir de", tópicos de benefícios com checks verdes e botões de ação com gradiente.
- **Planos e Cartão Fidelidade (`.ps-plan-card`):**
  - Suporte inteligente a planos com preço fixo mensal e modalidade **Preço Sob Consulta** (eliminando exibições de R$ 0,00 e exibindo badge elegante idêntico ao Plano Empresa, com botão automatizado para "Confira Valores" e direcionamento direto ao WhatsApp).
  - Gestão moderna no Painel Administrativo em AdminLTE 4 com divisão por cards, switch interativo "Preço Sob Consulta", badges informativos na listagem e **Live Preview Dinâmico do Card em Tempo Real** no cadastro e na edição.
- **Corpo Clínico & Médicos:**
  - Cards médicos modernos com fotos redondas, titulação de especialidade, CRM e botão direto de agendamento de consulta com o especialista.
- **Perguntas Frequentes Interativas (FAQ):**
  - Acordeões modernos com círculos de interrogação `?` à esquerda e chevrons rotativos à direita.
- **Rodapé Premium Escuro com Google Maps Embutido (`.ps-foco-footer`):**
  - 4 colunas perfeitamente alinhadas (Sobre a clínica, Especialidades, Links rápidos e Localização/Contato), ícones sociais circulares com hover animado e mapa interativo do Google Maps responsivo embutido com segurança.
- **Menu Deslizante Offcanvas Mobile (Drawer Lateral da Esquerda para a Direita):**
  - Abertura e fechamento suaves acelerados por hardware (`translate3d`), suporte a gestos swipe, backdrop com desfoque de vidro (*backdrop-filter: blur*), acordeões de navegação e acesso rápido aos canais de atendimento.
- **Botão Flutuante de WhatsApp Oficial & Box Pop-up Multicanais (Estilo Foco 7):**
  - Botão pulsante fixo (`.foco-whatsapp-float`) com indicador Online em tempo real e abertura interativa do **Box Pop-up Multicanais de Atendimento** (`#popupSupportWhatsapp`).
  - 5 canais categorizados com mensagens pré-formatadas para WhatsApp (Consultas & Especialidades, Exames & Laboratório, Odontologia, Cartão Fidelidade e Recepção/Dúvidas).
  - Botão flutuante integrado de **Voltar ao Topo** (`#btnVoltarAoTopo`) com detecção de scroll e animação suave.
- **Blog/Notícias Moderno & Carrossel Interativo na Home (`index.php`):**
  - **Carrossel Swiper 11 com 3 Cards:** Exibição dinâmica de 3 notícias em cards modernos no desktop (2 em tablets e 1 no mobile), com rotação suave, paginação por bullets, setas de navegação e pausa ao passar o mouse (`pauseOnMouseEnter`).
  - **Ordem Randômica Inteligente:** Embaralhamento (`shuffle`) das notícias mais recentes a cada requisição, oferecendo novidades constantes ao visitante da Home.
  - **Espaçamento e Hierarquia:** Botão "Ver Todas as Notícias & Artigos" espaçado com respiro generoso, sem tocar ou sobrepor os cards.
  - **Suíte de Compartilhamento Social nos Artigos (`news.php`):** Botões oficiais com a identidade de cada plataforma (WhatsApp, Facebook, X/Twitter, LinkedIn, Telegram) e botão "Copiar Link" com notificação instantânea via **Toastr**.
  - **Sistema Duplo de Comentários:** Abas interativas com comentários nativos da clínica (100% assíncronos via AJAX com proteção anti-spam por honeypot e avatar dinâmico) e integração com Facebook Comments.
  - **Padronização Global de Datas Brasileiras (`DD/MM/YYYY`):** Função unificada `pronto_format_date()` aplicada em todo o portal público e painel administrativo, normalizando datas antigas e garantindo formatação sem inversões.
- **Trabalhe Conosco:** Divulgação de vagas de emprego ativas com modal hospitalar de detalhes, badges de requisitos e candidatura direta via WhatsApp ou e-mail.
- **Tema Dark / Light Dinâmico e 100% Independente:**
  - Alternador de tema Claro / Escuro de alto contraste no cabeçalho e menu móvel, com notificações via Toastr.
  - **Isolamento de Estado:** O tema do site público é totalmente desacoplado do Painel Administrativo (`pronto_frontend_theme` vs `pronto_admin_theme`), garantindo que o tema escolhido pelo administrador no painel nunca interfira na navegação dos visitantes do portal.
  - **Controle Centralizado no Painel:** Opção nas configurações gerais (`admin/settings.php`) para ativar ou desativar o modo dark no site público com um único clique.
- **Interface e Feedback 100% Interativos:** Formulários públicos integrados com AJAX assíncrono (sem reload), notificações flutuantes com **Toastr** e caixas de diálogo elegantes com **SweetAlert2** para confirmações.
- **Padronização Estrita de Feedback Visual (SweetAlert2 vs. Toastr):**
  - **SweetAlert2 Exclusivo para Confirmações:** Modais com botões de confirmar/cancelar são acionados unicamente para ações críticas e irreversíveis (exclusão de registros, descarte de dados e logout). Nunca para retorno de salvamento ou validações.
  - **Toastr Global para Retornos do Banco e Validações:** Todo feedback de inserção, alteração, validação ou login é emitido via notificações Toastr elegantes no canto superior direito, sem interromper a navegação.
  - **Blindagem Anti-JSON e Eliminação de Flashes:** Motor SPA e endpoints AJAX isolados antes de cabeçalhos HTML, garantindo que respostas em JSON puro nunca sejam renderizadas como texto cru no DOM nem causem recarregamento de página.

### Painel Administrativo Moderno e Desacoplado (AdminLTE 4 + SPA)
- **Painel Totalmente Desacoplado via AJAX (SPA):**
  - Navegação fluida entre rotas sem refresh de página e sem cintilação (`admin/js/pronto-spa.js`).
  - Cabeçalho, menu lateral (sidebar), navbar e rodapé desacoplados, com transições instantâneas e barra de progresso no topo.
  - **Moldura Externa Fixa Dark Hospitalar (Sidebar + Navbar):** A barra lateral e o cabeçalho superior do painel administrativo permanecem com cor única fixa e consistente (`#0b1320`), nunca alterando sua tonalidade ao alternar entre tema Claro e Escuro das páginas, garantindo legibilidade impecável e fidelidade à Logo oficial do sistema.
  - **Central Unificada de Logotipos Oficiais:** Gestão centralizada em `admin/settings.php` para os dois tipos de logotipos: a **Logo Clara** (que alimenta a barra lateral do painel e as superfícies escuras do portal) e a **Logo Escura** (utilizada em superfícies claras e no login).
  - Submissão de formulários e uploads via `FormData` e `fetch` assíncrono com suporte nativo e transparente a respostas JSON e HTML.
  - **Ciclo de Vida Unificado e Blindagem Anti-Duplicação:** Inicialização centralizada de componentes (`reinitAllComponents`) com guardas atômicas e restritivas (`ps-summernote-init`, `ps-datatable-init`, `ps-select2-init`, `ps-datepicker-init`), eliminando por completo ferramentas duplicadas, toolbars sobrepostas ou conflitos entre abas.
- **Upload Drag & Drop com Preview em Tempo Real:**
  - Utilitário universal (`admin/js/pronto-uploader.js`) que transforma todos os campos de imagem em zonas modernas de arrastar e soltar com preview visual instantâneo e informações do arquivo.
- **Editor Rico Summernote Global Idempotente:**
  - Integrado globalmente em todas as áreas de texto elegíveis do painel administrativo, com isolamento contra textareas internos de codeview (`.note-codable`), sincronização bidirecional em tempo real e antes do envio de formulários.
- **Geração Automática de Slugs em Tempo Real:**
  - Digitação automática de URLs amigáveis conforme títulos e nomes são digitados nos módulos de Clínicas, Páginas, Notícias, Categorias, Serviços e Médicos.
  - Bloqueio de ajuste manual (`readonly`) para prevenir inconsistências, acentos inválidos e quebra de rotas no sistema.
- **Controle Individual de Seções via AJAX (`admin/secoes.php`):**
  - Painel exclusivo com switches interativos para ativar ou desativar em tempo real qualquer seção da página inicial (Serviços, Clínicas, Médicos, Preços, Depoimentos, Notícias, Parceiros) sem recarregar a tela.
- **Páginas Personalizadas de Manutenção e Erros:**
  - `manutencao.php`: Página de manutenção programada (HTTP 503) com canais de emergência, ativável diretamente pelo painel.
  - `404.php`, `500.php`, `403.php`: Páginas de erro humanizadas e estilizadas no padrão hospitalar Pronto Saúde.
- **Segurança de Padrão Militar & Firewall WAF Integrado (`admin/seguranca.php`):**
  - **Firewall de Aplicação Web (WAF):** Inspeção profunda e em tempo real de requisições contra injeção SQL (SQLi), Cross-Site Scripting (XSS), travessia de diretórios (Path Traversal/LFI) e execução remota de código (RCE).
  - **Defesa Ativa contra Força Bruta:** Bloqueio temporário (lockout) automático de IPs e contas após sucessivas tentativas incorretas de login, com tempo de suspensão ajustável e regeneração de sessão contra fixação.
  - **Armadilha Honeypot:** Campos invisíveis anti-robô que detectam e bloqueiam preenchimentos automatizados de formulários por scripts hostis.
  - **Headers de Alta Segurança & Anti-Vazamento:** Políticas estritas de HSTS, X-Content-Type-Options (nosniff), X-Frame-Options (anti-clickjacking), Referrer-Policy e ocultação total da assinatura do PHP.
  - **Controle de Acesso por IP & Quarentena Dinâmica:** Gestão integrada de Lista Branca (Whitelist), Lista Negra (Blacklist) e desbloqueio imediato de IPs bloqueados via painel administrativo.
  - **Auditoria e Logs em Tempo Real:** Registro detalhado de todos os incidentes com identificação de IP, endpoint atacado, severidade da ameaça e payload interceptado.
- **Design de Última Geração e Coerência Absoluta Dark / Light Mode:**
  - Construído sobre o **AdminLTE 4** e **Bootstrap 5.3**, com alternador dinâmico de tema (Claro / Escuro / Automático) na barra superior, tipografia nativa **Source Sans 3** e espaçamentos padronizados sem divergências de cores.
  - **Suíte de Alto Contraste para Modo Escuro:** Correção de tabelas, cartões, abas, modais, formulários, inputs, paginações DataTables, e integração total com componentes externos como **Select2**, **Datepicker**, **Summernote**, **SweetAlert2** e **Toastr**.
  - **Reconstrução das Páginas Internas do Site:** Modernização das páginas de especialidades (`department.php`), corpo clínico (`doctor.php`), notícias (`news.php`), termos institucionais e todos os layouts do gerenciador de páginas (`page.php`), mantendo 100% das funções e tabelas do banco de dados intactas.
- **Cabeçalho Fixo e Sidebar com Menus Treeview Agrupados & Modo Acordeão:**
  - Barra de navegação superior fixa (`sticky-top`) com efeito de desfoque de fundo (`backdrop-filter`).
  - Menu lateral 100% categorizado em grupos lógicos compactos (Administração, Notícias, Corpo Clínico, Serviços, Planos, Mídias, Elementos do Portal, Banners, Engajamento e Minha Conta).
  - **Modo Acordeão (Treeview Accordion):** Ao abrir qualquer menu pai, os outros menus abertos se fecham automaticamente, prevenindo menus extensos demais.
  - **Marcação Dinâmica de Página Ativa:** Destaque visual colorido no item filho e indicador no menu pai correspondente, sincronizados em PHP e no motor SPA via AJAX.
  - **Scroll Nativo e Suave (`sidebar-wrapper`):** Rolagem interna independente com scrollbar fina, impedindo cortes de menus ou botões no rodapé da página.
- **Sistema Universal de Máscaras de Entrada (`admin/js/pronto-masks.js`):**
  - Formatação em tempo real para Telefone/WhatsApp, CEP, CPF, CNPJ, Documento Dinâmico, Data, Hora e Moeda Brasileira (R$).
- **Preenchimento Automático via CEP com Auto Focus no Número:**
  - Integração assíncrona automática com a API pública ViaCEP durante a digitação de 8 dígitos de CEP.
  - Posicionamento automático com seleção imediata no campo de Número (`#numero_endereco`) assim que os dados do endereço são preenchidos.
- **Sistema Universal de Tooltips Bootstrap em Substituição ao `title` Nativo (`admin/js/pronto-global.js`, `footer.php`):**
  - Interceptação global em todo o sistema (admin e site público) convertendo automaticamente qualquer atributo `title` nativo em instâncias estilizadas de **Bootstrap Tooltip** (`data-bs-title`).
  - Delegação instantânea no `mouseover` para elementos dinâmicos (tabelas DataTables, modais, AJAX), exibição suave sem atrasos, design com Glassmorphism e desativação automática no clique para prevenir qualquer tooltip preso na tela.
- **Padronização Global de Uploads com Drag & Drop e Hover Informativo (`admin/js/pronto-uploader.js`, `admin/css/adminlte4-compat.css`):**
  - **Eliminação do Bug de Badges Vazando**: Correção definitiva do elemento órfão de dimensões que transbordava para fora da borda esquerda do box de upload.
  - **Imagem 100% Contida no Box de Upload**: Prévia centralizada e adaptativa dentro do box delimitado da Dropzone com bordas arredondadas e botão de remoção integrado.
  - **Exibição Inteligente de Dimensões Exclusivamente no Hover (`:hover`)**: Ao passar o cursor do mouse sobre o box de upload, um overlay translúcido (*glassmorphism*) exibe as dimensões reais da imagem (`Largura x Altura px`), a dimensão recomendada e as instruções de substituição.
  - **Dropzone Global Universal**: Aplicado de forma transparente a todos os campos de envio de fotos, banners, logotipos e avatares do painel.
- **Central Avançada & Hiper Atrativa de Popup Promocional (`admin/popup.php`, `inc/popup-promocional.php`, `header.php`):**
  - **Design Split-Screen Moderno de 2 Colunas**: Layout horizontal panorâmico hospitalar (`max-width: 860px`), distribuído harmonicamente em 45% para a coluna de fotografia médica de alta resolução e 55% para o corpo de apresentação, diferenciais e botões de ação, eliminando de forma definitiva fotos cortadas ou achatadas no topo.
  - **Botões de Ação Um ao Lado do Outro**: O botão CTA principal com gradiente teal e shimmer reflexivo e o botão secundário ("Agora não, fechar") em outline translúcido ficam perfeitamente alinhados na mesma linha horizontal (`d-flex align-items-center gap-2`), com adaptação fluida para empilhamento no mobile.
  - **Live Preview com Suporte Nativo a HTML Rico**: Mockup lateral no painel administrativo sincronizado em tempo real com eventos do Summernote (`summernote.change`, `summernote.keyup`), renderizando parágrafos, negritos e listas em HTML puro sem quebrar ou exibir entidades escapadas.
  - **Blindagem Anti-JSON**: Prevenção total de respostas JSON cruas na tela caso o formulário seja postado convencionalmente, com redirecionamento automático e feedback visual via SweetAlert2 e Toastr.
  - **Imagem Médica Institucional Oficial em 600 x 400 px**: Imagem fotográfica dedicada retratando equipe médica em ambiente hospitalar, proporção 3:2 nativa e leitura exata de resolução no box de upload.
  - **Gatilhos & Exibição**: Disparo por Tempo (Delay em ms), Rolagem (% Scroll Depth) ou Intenção de Saída (*Exit Intent* no desktop), além de posicionamento no Centro ou Flutuante nos cantos da tela.
  - **Auto-Fechamento Inteligente**: Contagem regressiva com barra de progresso visual decrescente e pausa automática no *hover*.
  - **Regras de Reabertura (Cooldown)**: Reexibição configurável após X Horas, X Dias, a cada sessão ou Nunca Mais (`never` no `localStorage`), com bypass automático para testes de administradores.
- **DataTables Responsive no Padrão AdminLTE 3 / 4:**
  - Tabelas totalmente responsivas com recolhimento inteligente de colunas em telas menores ou dispositivos móveis.
  - Botão circular expansível com ícone verde de sinal de mais (`+`) e sinal de menos (`-`) em vermelho ao expandir a linha filha com todos os dados e detalhes estruturados.
- **Padronização Visual Completa, Reformulação de Modelos de Páginas e Alinhamento de Botões:**
  - Modernização integral de mais de 90 páginas administrativas (`*-add.php`, `*-edit.php`, listagens e configurações) convertidas para os padrões oficiais do **AdminLTE 4** e **Bootstrap 5.3**.
  - Erradicação definitiva de classes legadas (`.box`, `.box-header`, `.box-body`, `<section class="content">`), adotando containers `.app-content-header`, `.app-content`, `.card card-outline`, cabeçalhos com breadcrumbs com ícones e rodapé padronizado.
  - Tipografia unificada e confortável (`0.95rem` no corpo, `0.875rem` em cabeçalhos de tabela, `0.935rem` em dados e `0.875rem` em `.btn-sm`), eliminando fontes minúsculas de 12px e botões desproporcionais.
  - Alinhamento automático de botões de ação nas tabelas (Editar, Deletar, Visualizar) lado a lado sem quebra feia, cabeçalhos de página proporcionais e grid de formulários perfeitamente alinhado.
  - Tela de recuperação de senha (`admin/recover.php`) completamente modernizada com Glassmorphism, Floating Labels e confirmações via SweetAlert2 no mesmo padrão do login.
- **Arquitetura Oficial de Abas (Tabs) e Resolução Definitiva de Navegação:**
  - Migração completa de todas as páginas com abas (`admin/settings.php`, `admin/menu-add.php`, `admin/advertisement-home.php`, `admin/profile-edit.php` e `admin/user-edit.php`) para a estrutura oficial `.card.card-primary.card-outline.card-outline-tabs`.
  - **Página de Configurações Geral (`admin/settings.php`) Totalmente Reformulada:** Barra de abas com scroll suave horizontal (`.ps-tabs-scrollable`), 10 seções categorizadas por ícones, upload Drag & Drop para Logo e Favicon com mockup de navegador, busca inteligente por CEP com auto focus no número, prévia de mapa Google Maps, simulador de busca Google SERP com contadores de caracteres, seletor de cores com paletas rápidas do Pronto Saúde e controle de seções da Home com switches visuais.
  - Persistência e restauração automática da aba ativa (`$active_tab`) em todos os formulários submetidos via POST e sincronização bidirecional com a URL hash (`#tab_1` a `#tab_10`).
  - Interceptação global de `window.alert` e `window.confirm` com SweetAlert2 e Toastr em 100% dos fluxos do sistema.
- **Sistema Completo e Funcional de Banners Publicitários (`admin/advertisement-*.php`, `inc/advertisement_helper.php`, `index.php`, `sidebar.php`, `category.php`):**
  - **Exibição Real no Portal Público:** Renderização automática de banners ativos diretamente em espaços integrados e responsivos do site público — Topo da Home (após Hero, `adv_id=1`), Abaixo das Notícias na Home (`adv_id=2`), Faixa após Serviços e Páginas de Categoria (`tbl_advertisement_category`), e Topo/Base da Barra Lateral do Blog e Notícias (`tbl_advertisement_sidebar` em `Sidebar Top` e `Sidebar Bottom`).
  - **Administração Moderna via AJAX + SweetAlert2 + Toastr:** Reescrita integral de `advertisement-home.php`, `advertisement-sidebar*.php` e `advertisement-category*.php` com KPIs em tempo real, filtros rápidos, switches assíncronos de Exibir/Ocultar (`Show`/`Hide`) via `admin/toggle-ajax.php`, suporte nativo a `.webp`, pré-visualização instantânea ao salvar e migração automática em `tools/migrate_advertisements.php`.
- **Gestão Integral de Sliders Hero (`admin/slider.php`, `admin/slider-edit.php`, `admin/slider-add.php`):**
  - Correção definitiva do erro de contagem de colunas do DataTables (`Incorrect column count`), alinhando 10 colunas em `<thead>` e `<tbody>`.
  - Edição completa de conteúdo do slider (`heading`, `subheading`, `content`, `button_text`, `button_url`, `position`, `status`, `photo`) com persistência em campo `TEXT`.
  - Renderização fluida do conteúdo textual (`hero-content-extra`) no slide da página principal (`index.php`) com contraste balanceado em modo claro e escuro.
  - Exclusão com confirmação global humanizada via SweetAlert2 e switches assíncronos de ativação.
- **Box Fixo de Atendimento Rápido na Hero 100% Editável pelo Painel Admin:**
  - Card de agendamento em 1 minuto fixo na Hero totalmente dinâmico, parametrizado em `tbl_settings` e gerenciável na aba "Seções Home" (`admin/settings.php`).
  - Customização de badges (esquerdo/direito), título, descrição, 4 botões de especialidades (ícones FontAwesome, títulos, subtítulos e destinos) e botão CTA principal.
  - Opção de ativar ou desativar o box, expandindo a apresentação principal da Hero quando inativo.
- **Refatoração e Edição Completa da Navegação e Menus (`admin/menu.php` e `admin/menu-edit.php`):**
  - Criação da página `admin/menu-edit.php` para edição integral de nome, tipo (Página, Categoria, Outro/Personalizado), slug de destino, URL externa, menu pai e ordem.
  - Refatoração da listagem em `admin/menu.php` com botão de edição direta, badges de hierarquia visual e exclusão segura com SweetAlert2.
- **Integração Facilitada e Paginação dos Comentários do Facebook (`admin/comment.php` e `news.php`):**
  - Painel facilitado para controle de comentários do Facebook: switch de ativação/desativação, campo para Facebook App ID, gerador inteligente de código SDK padrão em português (`pt_BR`) e controle de paginação de comentários (`data-numposts`) com botões rápidos (3, 5, 10, 15, 20).
  - Exibição dinâmica da caixa de comentários em cada post do blog (`news.php`), com a URL canônica do artigo e a quantidade limite de comentários por página configurada no admin.
- **Central Moderna & Dinâmica de Redes Sociais (`admin/social-media.php`):**
  - **Reformulação Integral do Layout:** Fim dos formulários inline verticais obsoletos. Interface convertida para grid responsivo de cards modernos com identidade visual colorida para cada marca (WhatsApp, Instagram, Facebook, YouTube, LinkedIn, X/Twitter, etc.).
  - **Métricas em Tempo Real:** Cards superiores com contadores automáticos de Redes Cadastradas, Redes Ativas no Portal e Redes Ocultas.
  - **Badges de Status Dinâmicos:** Indicadores visuais (`● Ativa` / `○ Oculta`) atualizados instantaneamente conforme o usuário digita ou limpa os links.
  - **Ações Rápidas por Rede:** Botão integrado *"Testar Link"* (abre o destino em nova aba) e botão *"Limpar"* para remoção rápida.
  - **Submissão 100% Assíncrona via AJAX:** Atualização instantânea com feedback via **Toastr**, animação de carregamento e fallback com **SweetAlert2** para limpeza geral de campos.
- **Catálogo Oficial das 16 Especialidades & Exames Clínicos (`admin/service.php`, `servicos.php` e `service/<slug>`):**
  - **16 Especialidades & Exames Ativos com Conteúdo Técnico Humanizado:**
    1. *Exame Toxicológico:* Detecção de larga janela (CNH categorias C, D e E, admissão/demissão CLT e concursos) com cadeia de custódia e laudo no RENACH.
    2. *Oftalmologia:* Consultas com biomicroscopia (lâmpada de fenda), refração computadorizada (grau de óculos e lentes), tonometria e fundo de olho.
    3. *Teste de Alergia:* Prick Test (teste de puntura cutânea) para alérgenos inalantes e alimentares com laudo imediato em 20 minutos.
    4. *Teste de Paternidade (DNA):* Marcadores STR com precisão superior a 99,99%, coleta indolor por swab bucal ou sangue e sigilo ético absoluto.
    5. *Exames Laboratoriais:* Mais de 1.500 análises clínicas (sangue, urina, fezes, hormonais, bioquímicos) com coleta humanizada e resultado online.
    6. *Ultrassonografia (Ultra):* Aparelhos modernos para ultrassom geral, obstétrico, morfológico, pélvico, transvaginal, articular e com Doppler.
    7. *MAPA 24 Horas:* Monitorização ambulatorial da pressão arterial com gravador digital compacto e laudo com parecer cardiológico.
    8. *Holter 24 Horas:* Monitoramento contínuo do ritmo elétrico cardíaco durante 1 dia para investigação precisa de arritmias e palpitações.
    9. *Eletrocardiograma (ECG):* Traçado de repouso para check-up de rotina, risco cirúrgico pré-operatório e atestados esportivos.
    10. *Psiquiatria:* Acolhimento médico humanizado para ansiedade, depressão, insônia, burnout, TDAH e prescrição responsável de receitas controladas.
    11. *Fonoaudiologia:* Reabilitação de fala infantil (troca de letras), gagueira, aperfeiçoamento da voz profissional, disfagia e audição.
    12. *Psicologia:* Psicoterapia individual para crianças, jovens e adultos com abordagens comprovadas (TCC e Psicanálise) sob sigilo ético.
    13. *Ginecologia & Obstetrícia:* Cuidado integral da mulher, preventivo (Papanicolau), pré-natal acolhedor, inserção de DIU, contracepção e menopausa.
    14. *Gastroenterologia (Gastro):* Diagnóstico de refluxo gastroesofágico, azia, gastrite, H. Pylori, síndrome do intestino irritável e esteatose hepática.
    15. *Pediatria:* Puericultura mensal, monitoramento de marcos do desenvolvimento da OMS, introdução alimentar e atendimento infantil carinhoso.
    16. *Contraprova Toxicológica & Laboratorial:* Custódia segura da amostra testemunha (Amostra B), abertura pericial e emissão de laudo para o Detran/CLT.
  - **Fotografias Dedicadas de Alta Resolução:** Conjunto exclusivo de fotos clínicas temáticas para cada um dos 16 serviços, acabando com imagens genéricas ou esquemas de baixa resolução.
  - **Exibição Inteligente na Home & Catálogo Completo:**
    - Home (`index.php`): Destaque harmônico para 6 pilares essenciais (Toxicológico, Oftalmologia, Pediatria, Ginecologia, Ultrassonografia e Exames Laboratoriais).
    - Catálogo (`servicos.php`): Exibição dos 16 cards na ordem exata de procura com tags de valores higienizadas (*Sob Consulta* e *A partir de R$ XX*) e botões de ação com integração direta ao WhatsApp.
    - Página Individual (`service.php`): Detalhes completos com navegação lateral dinâmica filtrando estritamente os serviços ativos.
- **Padronização Universal de Atalhos Rápidos (Switches Toggle AJAX) no Painel:**
  - **Correção Definitiva de Comunicação:** Resolução completa da falha de buffer em endpoints AJAX que gerava mensagens de "Falha na comunicação com o servidor". Esvaziamento proativo de buffers (`ob_end_clean()`) e criação do controlador universal `admin/toggle-ajax.php`.
  - **Switches de Status em Todo o Sistema:** Implementação padronizada de switches toggle instantâneos (`.form-switch`) em **100% das tabelas do painel**, permitindo ativar e desativar qualquer registro com 1 clique sem recarregar a tela:
    - **Páginas do Portal (`admin/page.php`):** Ativação/desativação e remoção automática de menus.
    - **Corpo Clínico & Médicos (`admin/doctor.php`):** Ativação instantânea de médicos no site.
    - **Serviços Médicos (`admin/service.php`):** Controle em tempo real da exibição de especialidades e cards.
    - **Sliders da Home (`admin/slider.php`):** Ligar/desligar slides do carrossel principal.
    - **Planos e Cartão Fidelidade (`admin/pricing-plan.php`):** Controle de exibição de planos e preços.
    - **Depoimentos de Pacientes (`admin/testimonial.php`):** Gestão rápida de avaliações aprovadas.
    - **Notícias & Blog (`admin/news.php`):** Alternância entre Publicada e Rascunho.
    - **Galeria de Fotos (`admin/photo.php`) & Vídeos (`admin/video.php`):** Visibilidade em tempo real.
    - **Perguntas Frequentes (`admin/faq.php`):** Controle de exibição de dúvidas frequentes.
  - **Script Global `admin/js/pronto-switches.js`:** Gerenciador universal com suporte a DataTables (mesmo com busca e paginação ativa), atualização dinâmica de badges, feedback por Toastr / SweetAlert2 e reversão automática em caso de instabilidade.
- **Aplicativo PWA (Progressive Web App) & Banner de Instalação Inteligente (`admin/pwa.php`, `inc/pwa-install-banner.php`, `assets/css/pronto-pwa-banner.css`, `assets/js/pronto-pwa.js`):**
  - **Substituição do Prompt Padrão e Feio do Navegador:** Interceptação elegante do evento nativo `beforeinstallprompt` (`e.preventDefault()`), suprimindo as caixas cinzas ou genéricas dos navegadores desktop/mobile e disparando uma experiência de conversão premium, acolhedora e alinhada ao Design System Pronto Saúde.
  - **100% dos Textos e Mensagens Configuráveis pelo Painel:** Controle total de cada palavra exibida no banner pelo administrador em `admin/pwa.php`:
    - Selo/Badge superior, Título principal, Subtítulo de apoio e Descrição persuasiva completa.
    - 3 Chips rápidos de vantagens em campos independentes (ex: *1 clique*, *Carteirinha Digital*, *0 MB*).
    - Texto do Botão Principal de Instalação e Texto do Botão Secundário de Dispensar (*"Agora não"*).
    - Título e Mensagem de Sucesso (após o paciente aceitar a instalação).
  - **Guia Visual Especial para iPhone / iPad (iOS Safari) 100% Customizável:** Modal ilustrado orientando o paciente no Safari, com título, subtítulo, 3 passos ilustrados e botão de conclusão totalmente editáveis no painel.
  - **Controle Robusto de Tempo de Espera (Delay em Segundos):** Configuração direta no painel administrativo do tempo exato de espera (ex: 3s após o carregamento da página) para entrada suave e não-invasiva do banner.
  - **Frequência de Reexibição Inteligente (Cooldown em Dias):** Temporizador persistente no navegador (`localStorage`) que evita incomodar o paciente caso ele clique em "Agora não" ou feche o banner (opções para a cada sessão, 1, 3, 7 dias recomendados, 14 ou 30 dias).
  - **Posicionamento Flexível na Tela:** 4 disposições configuráveis: Canto Inferior Direito, Canto Inferior Esquerdo, Centro Inferior e Barra Fixa no Rodapé.
  - **Gatilho Global de Instalação:** Qualquer botão ou link no portal público pode disparar o banner ou a instalação imediata bastando adicionar a classe `.btn-trigger-pwa-install` ou o atributo `[data-pwa-install]`.
  - **Live Preview Dinâmico em Tempo Real:** Simulador interativo na coluna lateral do painel administrativo que atualiza absolutamente todos os textos, chips, cores, ícones e botões simultaneamente durante a digitação, com botões para testar animação e visualizar o modal do iOS.
  - **Switches Rápidos via AJAX:** Ativação ou desativação instantânea do PWA Global e do Banner de Instalação com 1 clique no topo do painel.
  - **Manifesto Web Dinâmico (`manifest.webmanifest.php`):** Emissão automática e em tempo real dos metadados W3C PWA direto do banco de dados com atalhos de aplicativo integrados.
  - **Service Worker Inteligente (`sw.js`):** Cache avançado com estratégias *Network First* para páginas dinâmicas e *Stale-While-Revalidate* para assets estáticos (CSS, JS, imagens, fontes), garantindo menor tempo de abertura e navegação acelerada mesmo com oscilações de sinal.
- **Banner de Popup Promocional & Avisos da Home (`admin/popup.php`):**
  - Gestão de campanhas sazonais, avisos de feriados, vacinação e promoções do cartão fidelidade.
  - Personalização de título, mensagem, banner ilustrativo, botão com link personalizado, tempo de espera para abertura (delay em ms) e frequência de exibição (controle de expiração via cookies).
  - Preview ao vivo em modal simulado direto no painel administrativo.
- **Sistema LGPD Moderno com Glassmorphism (`footer.php`):**
  - Banner de consentimento com efeito de vidro fosco (`backdrop-filter: blur(16px)`), bordas suaves e paleta médica turquesa.
  - Modal intuitivo de preferências para cookies essenciais e analíticos em estrita conformidade com a Lei Geral de Proteção de Dados (LGPD).
  - Armazenamento persistente e seguro das preferências no navegador (`localStorage`).
- **Reformulação Visual, Performance & Carregamento Assíncrono do Site Público:**
  - **Design System Inovador de 2026 (`assets/css/pronto-modern-frontend.css`):** Cores tailored (`#0a6b74` e `#00b4d8`), tipografia contemporânea Plus Jakarta Sans, sombras volumétricas suaves, bordas arredondadas e micro-animações interativas nos cards.
  - **Carregamento Assíncrono Universal (Lazy Loading):** Atributos nativos `loading="lazy"` e `decoding="async"` aliados a `IntersectionObserver` progressivo com transições suaves de fade-in em fotos e vídeos.
  - **Otimização de Performance:** Menor tempo de abertura de páginas, eliminação de scripts bloqueantes legados, pré-conexão com repositórios de fontes e aceleração de hardware em carrosséis e no menu drawer offcanvas.
- **Controle Unificado de Seções da Home & Páginas do Sistema (`admin/secoes.php`):**
  - **Gestão Centralizada 100% via AJAX:** Tela unificada que reúne tanto os blocos da Home (Serviços Médicos, Clínicas/Departamentos, Médicos, Planos, Depoimentos, Blog/Notícias, Parceiros e Modo Manutenção) quanto **todas as páginas institucionais e multipage** do sistema (`tbl_page`).
  - **Chaves Switch AJAX Independentes:** Ativação e desativação em tempo real com 1 clique para qualquer página (Vídeos, Fotos, Odontologia, Médicos, Serviços, Fidelidade, FAQ, Contato, Sobre, Trabalhe Conosco, etc.), com feedback imediato via **Toastr** e **SweetAlert2**.
  - **Filtros Dinâmicos e Busca Rápida:** Filtros por categorias (*Todas*, *Home*, *Páginas*, *Ativas* e *Ocultas*) e campo de pesquisa instantânea para localização imediata de qualquer página ou seção.
- **Gestor de Páginas & Controle de Visibilidade Individual (`admin/page.php`):**
  - **Ativação e Desativação Instantânea em Tempo Real:** Chaves switch AJAX (`.form-switch`) para cada página do portal (página de médicos e todas as demais páginas do sistema e personalizadas), permitindo ligar e desligar a visibilidade de qualquer página a qualquer momento sem recarregar a tela.
  - **Ocultação Automática dos Menus de Navegação:** Ao desativar uma página (ex: *Corpo Clínico & Médicos*), o link é automaticamente removido do menu desktop principal e do menu móvel deslizante (drawer offcanvas), evitando links quebrados.
  - **Ocultação em Seções da Home e Rodapé:** A página desativada também é ocultada dinamicamente das seções da página inicial e dos links institucionais do rodapé (`footer.php`).
  - **Bloqueio de Rota Direta com Proteção Ativa:** Qualquer tentativa de acesso direto à URL de uma página desativada é interceptada de forma segura e redirecionada para a página inicial com aviso informativo Toastr amigável (*"A página solicitada está temporariamente desativada pelo administrador."*).
  - **Painel com Indicadores Rápidos & Filtros:** Cards no topo com contadores de páginas totais, ativas, desativadas e nativas do sistema, além de busca instantânea e filtros rápidos por status.
- **Central Avançada de Otimização de SEO & Compartilhamento Social (`admin/seo.php`):**
  - **Otimização Abrangente de Metadados em Todas as Páginas:**
    - Títulos (Meta Titles) profissionais entre 45 e 65 caracteres com branding consistente (`| Pronto Saúde`).
    - Descrições (Meta Descriptions) persuasivas e de alta conversão entre 120 e 165 caracteres com chamada para ação clara.
  - **Palavras-Chave Individuais Separadas por Linha (Enter):**
    - Cadastro e gravação individual de cada palavra-chave por quebra de linha (`\n`), eliminando a fragilidade de separação por vírgulas no banco de dados.
    - **Interface Interativa com Badges de Tags:** Input de adição rápida com tecla **Enter**, badges visuais coloridos com botão `x` para exclusão e textarea monoespaçado para conferência.
    - **Conversor Inteligente de Listas:** Botão utilitário que transforma listas coladas com vírgulas ou ponto-e-vírgula em quebras de linha limpas e desduplicadas automaticamente.
    - **Compatibilidade Plena com Crawlers (`header.php`):** No portal público, as palavras-chave gravadas por Enter são convertidas automaticamente para o formato padrão W3C separado por vírgula na tag `<meta name="keywords" content="...">`.
  - **Imagens de Compartilhamento Social (Open Graph / WhatsApp / Facebook / Twitter):**
    - Dimensão oficial ouro: **1200 x 630 pixels** (proporção widescreen 1.91:1) com gradiente corporativo hospitalar, logotipo em alta resolução e ícones temáticos dedicados.
    - Conjunto exclusivo de imagens temáticas geradas para cada página do portal (`og_home.jpg`, `og_doctor.jpg`, `og_servicos.jpg`, `og_fidelidade.jpg`, `og_odontologia.jpg`, `og_news.jpg`, `og_trabalhe_conosco.jpg`, `og_convenio.jpg`, `og_privacidade.jpg`, `og_rsocial.jpg`).
    - Zona moderna de Upload Drag & Drop com medição de dimensões em tempo real, validação de proporção ideal e restauração com 1 clique para a imagem padrão da página.
  - **Gerador Automático de Hashtags para Redes Sociais (`#tab-social`):**
    - Geração em tempo real de hashtags formatadas a partir das palavras-chave configuradas (ex: `#ProntoSaude #ClinicaMedicaRJ #ConsultasExames`) com botão rápido *"Copiar Hashtags"* para a área de transferência.
  - **Simulador Visual de Busca Google (SERP) & Social Card:**
    - Visualização fidedigna em tempo real com alternador de exibição Desktop (650px) e Mobile (375px), contadores coloridos e checklist com cálculo automático da pontuação técnica de SEO (0 a 100).
- **Gestão Integral do Cartão Fidelidade (`admin/pricing-plan.php`):**
  - Menu mobile/tablet deslizante de alta performance acelerado por hardware (`translate3d`), com animação elástica suave.
  - Suporte completo a gestos de toque (*swipe* para a esquerda para fechar), tecla `ESC`, botão `X` e backdrop blur com desfoque de vidro.
  - Submenus em formato acordeão com chevrons rotativos e canais de contato rápido integrados.
- **Gestão Integral do Cartão Fidelidade (`admin/pricing-plan.php`):**
  - Criação, edição, exclusão e chave de ativação/desativação instantânea com `.form-switch` via AJAX com impacto imediato no portal público (`fidelidade.php` e `index.php`).
- **Defesa Global Anti-Robô com Google reCAPTCHA e Honeypot:**
  - Configuração no painel (`admin/settings.php`), integração com a API oficial do Google via backend (cURL) e honeypot invisível para descarte automático de spambots.
- **Correção Abrangente de Acentuação e Encoding:**
  - Banco de dados e arquivos 100% saneados em UTF-8 (`utf8mb4`), eliminando caracteres corrompidos (`?`) e garantindo ortografia correta da língua portuguesa.
- **KPIs Modernos e Interativos:**
  - 8 Cards de métricas com gradientes elegantes e contadores em tempo real.
  - Gráficos analíticos interativos via **ApexCharts** sincronizados com o tema Dark/Light.
  - Painel de Ações Rápidas (Quick Actions) para acesso imediato a cadastros e suporte técnico.
- **Gestão de Usuários e Permissões:** Perfis diferenciados (Super Admin, Admin, Publisher) com menu lateral categorizado e controle de acesso.
- **CMS Integrado:** Gestão completa de notícias, banners, depoimentos, fotos e vídeos com confirmações personalizadas via **SweetAlert2**.
- **Gestão de Escalas de Atendimento & Horários de Plantão (`admin/extra.php`, `admin/extra-add.php`, `admin/extra-edit.php`):**
  - Controle completo dos turnos, especialidades, dias da semana e horários dos médicos com mini cards de KPIs, busca instantânea e filtros por dia.
  - Prévia ao vivo estilo crachá de plantão (Live Preview em tempo real) e salvamento 100% assíncrono (AJAX) com SweetAlert2.
- **Gestão de Especialidades Médicas & Designações (`admin/designation.php`):**
  - Modais ágeis sem recarregar a tela para inclusão, renomeação e visualização dos médicos associados com fotos, CRM e status.
  - Bloqueio inteligente de integridade referencial impedindo a exclusão de especialidades com médicos ativos.
- **Popup Promocional & Avisos da Clínica (`admin/popup.php` e `inc/popup-promocional.php`):**
  - Controle 100% dinâmico no painel administrativo com Live Preview fiel ao site: personalização do Selo/Badge superior (`popup_badge`), título, mensagem com suporte a rich text, switch de imagem ilustrativa (`popup_show_image`), upload drag & drop, botão CTA, botão secundário ("Agora não, fechar"), temporizador de abertura (`popup_delay`) e controle inteligente de expiração via `localStorage` (`popup_expire_hours`) compatível com modo Claro e Escuro.
- **Padronização Global de Inputs e Formulários (`admin/css/adminlte4-compat.css`):**
  - Altura unificada de 44px para todos os inputs de linha única (`text`, `email`, `password`, `number`, `tel`, `url`, `search`, `date`, `time`, `datetime-local`, `select` e `Select2`), com border-radius moderno de 8px (0.5rem), padding consistente (0.55rem 0.95rem) e foco padronizado.
  - Sincronização e alinhamento milimétrico do Select2 (altura, setas, busca interna e dropdown), Input Groups com bordas contínuas e ícones de calendário/relógio adaptados com alto contraste no Dark Mode.

- **Padronização Global de Inputs e Formulários (`admin/css/adminlte4-compat.css`):**
  - Altura unificada de 44px para todos os inputs de linha única (`text`, `email`, `password`, `number`, `tel`, `url`, `search`, `date`, `time`, `datetime-local`, `select` e `Select2`), com border-radius moderno de 8px (0.5rem), padding consistente (0.55rem 0.95rem) e foco padronizado.
  - Sincronização e alinhamento milimétrico do Select2 (altura, setas, busca interna e dropdown), Input Groups com bordas contínuas e ícones de calendário/relógio adaptados com alto contraste no Dark Mode.

## 🛠️ Tecnologias e Linguagens

- **Backend:** PHP 8.4 (PDO nativo com prepared statements reais e timezone configurado)
- **Banco de Dados:** MySQL/MariaDB (`utf8mb4_unicode_ci` e timezone `-03:00`)
- **Painel Administrativo:** AdminLTE 4, Bootstrap 5.3, Bootstrap Icons, FontAwesome 6, ApexCharts, OverlayScrollbars
- **Notificações & Confirmações:** SweetAlert2 e Toastr integrados globalmente (sem alerts ou confirms nativos)
- **Frontend (Público):** HTML5 semântico, CSS3, JavaScript (jQuery), Bootstrap, Owl Carousel, bxSlider
- **Integração:** API de compartilhamento social (ShareThis), WhatsApp dinâmico.

## ⚙️ Configuração e Instalação

1. Clone o repositório ou faça o upload dos arquivos para o diretório web (`public_html` ou similar).
2. Configure o banco de dados:
   - Importe o arquivo `.sql` da estrutura do sistema.
3. Conecte o banco de dados:
   - Edite o arquivo `admin/config.php` informando `$dbhost`, `$dbname`, `$dbuser` e `$dbpass`.
4. Ajuste de fuso horário:
   - O projeto está padronizado para `America/Sao_Paulo` (GMT-3) tanto na camada PHP quanto nas sessões MySQL.
5. Ajuste de charset e encoding:
   - Todo o código-fonte é gravado em **UTF-8 sem BOM**.
   - As conexões PDO utilizam estritamente `utf8mb4`.

## 🔒 Segurança e Performance

- Senhas geradas e autenticadas com Hash seguro.
- Conexão PDO segura com desativação de emulação (`PDO::ATTR_EMULATE_PREPARES => false`), prevenindo SQL Injection.
- Proteção XSS aplicada em saídas dinâmicas com `htmlspecialchars()`.
- Consultas otimizadas com comandos atômicos e consultas indexadas, evitando loops N+1.
- Compatibilidade estrita e testada com **PHP 8.4**.

## 👨‍💻 Boas Práticas (Desenvolvimento e Agentes de IA)

- **REGRA CRÍTICA DE CODIFICAÇÃO (NUNCA USAR UTF-8 COM BOM):**
  - **É terminantemente proibido o uso de UTF-8 com BOM (`\xEF\xBB\xBF`)** em qualquer arquivo do projeto (`.php`, `.js`, `.css`, `.json`, etc.).
  - O BOM descarrega bytes invisíveis antes do cabeçalho PHP, gerando erros de `headers already sent`, quebrando payloads JSON de APIs/AJAX e corrompendo caracteres acentuados da língua portuguesa.
  - Para validação e correção automática, execute: `php tools/check_no_bom.php`.
  - Configurações obrigatórias registradas em `.editorconfig`, `.gitattributes`, `.agents/rules/utf8_no_bom.md` e `AGENTS.md`.
- **Charset do Banco:** Sempre utilizar `utf8mb4` com collation `utf8mb4_unicode_ci` no MySQL para preservar a integridade ortográfica.
- **Alertas e Confirmações:** Nunca utilizar o `alert()` ou `confirm()` padrão do navegador; utilizar o utilitário global `window.notificar` (Toastr) ou `Swal.fire` (SweetAlert2).
- **Idioma:** Toda comunicação, commits e documentação devem ser mantidos em português brasileiro.
- Manter o arquivo `CHANGELOG.md` atualizado com o histórico de versões mais recente no topo.
