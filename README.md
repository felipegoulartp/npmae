# NutriPNAE - Plataforma de Gestão da Alimentação Escolar

**Plataforma de Elaboração e Cálculo Nutricional de Cardápios Semanais para o Núcleo do PMAE (Programa Municipal de Alimentação Escolar).**

Este projeto foi desenvolvido para ser uma ferramenta digital completa, destinada a nutricionistas e gestores do Programa Nacional de Alimentação Escolar (PNAE).
O objetivo principal é otimizar e simplificar a gestão do programa em nível municipal, automatizando tarefas complexas e garantindo a conformidade nutricional dos cardápios oferecidos aos alunos da rede pública de ensino.

---

## 🎯 Propósito e Metas

A plataforma NutriPNAE visa transformar a maneira como os cardápios escolares são planejados e gerenciados, oferecendo:

* **Agilidade:** Reduzir drasticamente o tempo gasto na elaboração de cardápios semanais e no cálculo manual de nutrientes.
* **Precisão Nutricional:** Garantir que todos os cardápios atendam às exigências nutricionais estabelecidas pelo FNDE, com cálculos automáticos e precisos.
* **Padronização:** Criar um ambiente unificado para a gestão de fichas técnicas (preparações), custos de alimentos e projetos de cardápios.
* **Tomada de Decisão:** Fornecer relatórios e análises diárias e semanais que auxiliam o nutricionista a fazer ajustes e garantir uma alimentação balanceada e de qualidade.
* **Escalabilidade:** Iniciar com a gestão municipal (PMAE) com o objetivo de expandir para uma solução nacional.

---

## ✨ Funcionalidades Principais

A plataforma conta com um conjunto de ferramentas integradas para cobrir todo o ciclo de planejamento alimentar no âmbito do PNAE.

* **Dashboard Central (`home.php`)**:
    * Visão geral de todos os projetos de cardápios, fichas técnicas e custos.
    * Acesso rápido para criar, editar, duplicar ou excluir cardápios e preparações.

* **Montador de Cardápios (`index.php`)**:
    * Interface visual em grade para montar cardápios semanais (Segunda a Sexta).
    * Adição e remoção de alimentos e preparações com poucos cliques.
    * Sistema de "Grupos de Instância" para agrupar alimentos idênticos (ex: Arroz servido em dois dias diferentes pode pertencer ao mesmo grupo de planejamento).
    * Controle de datas e dias não letivos (feriados).

* **Gestão de Fichas Técnicas (Preparações)** (`fichastecnicas.php`):
    * Criação de receitas e preparações personalizadas (ex: "Baião de Dois", "Frango ao Molho").
    * Cadastro de ingredientes, modo de preparo, rendimento e peso da porção.
    * Cálculo nutricional automático por porção para cada ficha técnica criada.

* **Cálculo Nutricional Automatizado (`api_calculator.php`)**:
    * API interna que calcula em tempo real os totais de energia (Kcal), macronutrientes (Carboidratos, Proteínas, Lipídios) e micronutrientes (Cálcio, Ferro, Sódio, etc.).
    * Análise diária e média semanal comparada com as referências do FNDE para a faixa etária selecionada.

* **Gestão de Custos de Alimentos (`custos.php`)**:
    * Ferramenta para cadastrar e atualizar o preço dos ingredientes, auxiliando na análise financeira dos cardápios.

* **Exportação para Excel (`export_xlsx.php`)**:
    * Funcionalidade para exportar o cardápio semanal completo, incluindo a análise nutricional, para um arquivo `.xlsx`, facilitando a impressão e o compartilhamento.

---

## 📚 Fontes de Dados e Referências Técnicas

A confiabilidade dos cálculos nutricionais é um pilar deste projeto. Para garantir a precisão, utilizamos como base fontes de dados e documentos oficiais de grande renome na área de nutrição no Brasil.

### 1. Composição dos Alimentos

A base de dados de ingredientes da plataforma, contida na tabela `ingredientes` do banco de dados, foi construída a partir da **Tabela Brasileira de Composição de Alimentos (TACO)**. A TACO é uma referência nacional, desenvolvida pelo Núcleo de Estudos e Pesquisas em Alimentação (NEPA) da UNICAMP, que fornece informações detalhadas sobre a composição centesimal (macronutrientes, umidade, cinzas) e micronutrientes de centenas de alimentos consumidos no Brasil.

### 2. Referências Nutricionais do PNAE

Os valores de referência para as necessidades nutricionais diárias (energia, macro e micronutrientes) são baseados estritamente nas diretrizes do **Fundo Nacional de Desenvolvimento da Educação (FNDE)**, órgão responsável pelo PNAE.

* As metas nutricionais são calculadas como um percentual das necessidades diárias, variando conforme o número de refeições oferecidas (ex: 20%, 30% ou 70% do VET - Valor Energético Total).
* A plataforma implementa as recomendações específicas por **faixa etária e modalidade de ensino**, conforme detalhado nas resoluções e notas técnicas do FNDE.
* A estrutura de dados `referenciaValoresPnae` presente no arquivo `assets/js/cardapio.js` é uma implementação direta dessas tabelas de referência, permitindo uma comparação visual rápida na tela do montador de cardápios.

---

## 💻 Pilha Tecnológica (Stack)

O projeto foi construído utilizando as seguintes tecnologias:

* **Back-end:** **PHP 8+**
* **Front-end:** **HTML5**, **CSS3**, **JavaScript (ES6+)**
* **Biblioteca JavaScript:** **jQuery 3.7.1** para manipulação do DOM e requisições AJAX.
* **Banco de Dados:** A aplicação utiliza **PDO (PHP Data Objects)**, sendo compatível com bancos de dados SQL como **MySQL** ou **MariaDB**.
* **Dependências (via Composer):**
    * `phpoffice/phpspreadsheet`: Para a funcionalidade de exportação de dados para planilhas Excel (.xlsx).

## 📂 Estrutura do Projeto

A organização dos arquivos e diretórios foi pensada para separar as responsabilidades da aplicação, facilitando a manutenção e o desenvolvimento de novas funcionalidades.

* `/` **(Diretório Raiz)**
    * Contém as **páginas principais** que o usuário acessa diretamente. Várias delas estão em fase de testes, sem muitas funcionalidades.
    * **Arquivos-chave:**
        * `home.php`: O painel de controle (Dashboard) do usuário.
        * `index.php`: A interface principal para montar e editar os cardápios semanais.
        * `fichastecnicas.php`: Página dedicada à gestão completa das fichas técnicas.
        * `login.php`, `register.php`, `logout.php`: Scripts de autenticação e gerenciamento de sessão.

* `/assets/`
    * Armazena todos os **recursos de front-end**.
    * **Subdiretórios:**
        * `/css/`: Contém as folhas de estilo (`global.css`, `cardapio.css`) que definem a aparência da plataforma.
        * `/js/`: Contém os arquivos JavaScript (`global.js`, `cardapio.js`) responsáveis pela interatividade e comunicação com o back-end.

* `/includes/`
    * Guarda os **componentes de PHP reutilizáveis** que são incluídos em várias páginas.
    * **Arquivos-chave:**
        * `db_connect.php`: Centraliza a lógica de conexão com o banco de dados.
        * `header.php`: O menu de navegação superior.
        * `sidebar.php`: O menu de navegação lateral.

* **Arquivos de Ações e APIs (no diretório raiz)**
    * São os scripts PHP que funcionam como **back-end para as requisições AJAX** feitas pelo JavaScript, processando dados sem recarregar a página.
    * **Arquivos-chave:**
        * `preparacao_actions.php`: Lida com a criação, atualização e exclusão das fichas técnicas (preparações).
        * `project_actions.php`: Gerencia as ações relacionadas aos projetos de cardápios (criar, renomear, duplicar, etc.).
        * `api_calculator.php`: O motor de cálculo nutricional da plataforma.
        * `export_xlsx.php`: Responsável por gerar os arquivos de planilha Excel para download.

---

## 🚀 Como Executar o Projeto Localmente

Para configurar e executar a plataforma em um ambiente de desenvolvimento local, siga os passos abaixo:

1.  **Pré-requisitos:**
    * Um ambiente de servidor local como XAMPP, WAMP ou Laragon que inclua:
        * Apache
        * PHP (versão 8.0 ou superior)
        * MySQL ou MariaDB

2.  **Instalação:**
    * Clone ou baixe este repositório para o diretório `htdocs` (ou equivalente) do seu servidor local.
    * Execute `composer install` na raiz do projeto para instalar as dependências (como `phpoffice/phpspreadsheet`).

3.  **Banco de Dados:**
    * Crie um novo banco de dados no seu gestor (ex: phpMyAdmin).
    * Importe o arquivo `.sql` do projeto (se disponível) para criar todas as tabelas necessárias (`usuarios`, `cardapio_projetos`, `ingredientes`, `faixas_etarias`, etc.).
    * *Observação: Se um arquivo de dump não estiver disponível, será necessário criar as tabelas manualmente com base na estrutura usada nos arquivos PHP.*

4.  **Configuração:**
    * Abra o arquivo `includes/db_connect.php`.
    * Altere as variáveis `$db_host`, `$db_name`, `$db_user`, e `$db_pass` com as credenciais do seu banco de dados local.

5.  **Execução:**
    * Inicie os serviços do Apache e MySQL no seu painel de controle (XAMPP, etc.).
    * Abra o navegador e acesse `http://localhost/nome-da-pasta-do-projeto/`. Você será direcionado para a página de login.

---

## 🤝 Como Contribuir

Contribuições são bem-vindas! Se você tem ideias para novas funcionalidades, melhorias na usabilidade ou correções de bugs, sinta-se à vontade para abrir uma *Issue* ou enviar um *Pull Request*.

1.  Faça um *fork* do projeto.
2.  Crie uma nova *branch* para sua funcionalidade (`git checkout -b feature/NovaFuncionalidade`).
3.  Faça o *commit* de suas alterações (`git commit -m 'Adiciona NovaFuncionalidade'`).
4.  Faça o *push* para a *branch* (`git push origin feature/NovaFuncionalidade`).
5.  Abra um *Pull Request*.

---

## 📄 Licença

Este projeto ainda não possui uma licença definida.
