/*
 * ============================================================
 *  DADOS DO SITE — edite este arquivo para mudar os contatos
 * ============================================================
 *
 * Cada ponto tem:
 *   id        → identificador único, sem espaços nem acentos (usado no link)
 *   numero    → número do ponto (ex.: "12")
 *   regiao    → bairro/região do ponto (ex.: "Capivari"); os pontos são agrupados por região
 *   nome      → nome do ponto
 *   endereco  → (opcional) endereço ou referência
 *   telefone  → (opcional) telefone fixo do ponto
 *   mapa      → (opcional) link do ponto no Google Maps; ativa o botão "Como chegar"
 *   lat, lng  → (opcional) latitude e longitude do ponto, ex.: -22.7395 e -45.5913;
 *               ativam o botão "Perto de mim", que ordena os pontos pela distância
 *               (sem mapa, o "Como chegar" usa estas coordenadas ou o endereço)
 *   taxistas  → lista de taxistas do ponto
 *
 * Cada taxista tem:
 *   nome      → nome do taxista
 *   carro     → modelo do carro (ex.: "Chevrolet Spin Prata")
 *   telefone  → celular com DDD, ex.: "(12) 99999-0000"
 *   whatsapp  → (opcional) número do WhatsApp, se for diferente do telefone
 *   foto      → (opcional) caminho da foto, ex.: "fotos/joao.jpg"
 *               sem foto, o site mostra as iniciais do nome
 *
 * Na mensagem do WhatsApp, {nome} é trocado pelo primeiro nome do taxista
 * e {ponto} pelo nome do ponto.
 *
 * Cada apoiador (lista "apoiadores", no fim do arquivo) tem:
 *   nome      → nome da empresa ou pessoa
 *   logo      → (opcional) caminho do logo, ex.: "apoiadores/padaria.png"
 *               sem logo, o site mostra o nome escrito
 *   descricao → (opcional) uma frase curta, ex.: "Padaria e confeitaria"
 *   site      → (opcional) link do site ou Instagram, ex.: "https://instagram.com/padaria"
 *
 * Exemplo de apoiador:
 *   { nome: "Padaria Serrana", logo: "apoiadores/padaria.png",
 *     descricao: "Padaria e confeitaria no Capivari", site: "https://instagram.com/padariaserrana" }
 *
 */

window.TAXI_DADOS = {
  "cidade": "Campos do Jordão",
  "dddPadrao": "12",
  "regioes": [
    "Abernéssia",
    "Jaguaribe",
    "Capivari"
  ],
  "mensagemWhatsapp": "Olá, {nome}! Peguei seu contato no TaxiCampos ({ponto}) e gostaria de solicitar uma corrida.",
  "pontos": [
    {
      "id": "avenida",
      "numero": "01",
      "regiao": "Abernéssia",
      "nome": "Ponto Avenida",
      "endereco": "Av. Dr. Januário Miraglia, 1240 - Abernéssia",
      "telefone": "",
      "mapa": "",
      "lat": "-22.7389428",
      "lng": "-45.5925293",
      "taxistas": []
    },
    {
      "id": "elite",
      "numero": "02",
      "regiao": "Abernéssia",
      "nome": "Ponto Elite",
      "endereco": "Av. Emílio Ribas - Abernéssia",
      "telefone": "",
      "mapa": "",
      "lat": "-22.7383152",
      "lng": "-45.5919612",
      "taxistas": [
        {
          "nome": "André Torquato",
          "carro": "Gol branco",
          "telefone": "(12) 99642-5403",
          "foto": "fotos/andre-torquato.jpg"
        },
        {
          "nome": "Octacilio Táxi",
          "carro": "Duster branca",
          "telefone": "(12) 99758-0035",
          "foto": "fotos/octacilio-taxi.jpg"
        }
      ]
    },
    {
      "id": "novo",
      "numero": "03",
      "regiao": "Abernéssia",
      "nome": "Ponto Novo",
      "endereco": "Av. Dr. Januário Miraglia, 1201 - Abernéssia",
      "telefone": "",
      "mapa": "",
      "lat": "-22.7369959",
      "lng": "-45.5906476",
      "taxistas": []
    },
    {
      "id": "pao-de-acucar",
      "numero": "04",
      "regiao": "Abernéssia",
      "nome": "Ponto Pão de Açúcar",
      "endereco": "Av. Dr. Januário Miraglia, 1772 (supermercado Pão de Açúcar) - Abernéssia",
      "telefone": "",
      "mapa": "",
      "lat": "-22.7361998",
      "lng": "-45.5885032",
      "taxistas": []
    },
    {
      "id": "piratininga",
      "numero": "05",
      "regiao": "Abernéssia",
      "nome": "Ponto Piratininga",
      "endereco": "Av. Dr. Januário Miraglia, 608 (supermercado Piratininga) - Abernéssia",
      "telefone": "",
      "mapa": "",
      "lat": "-22.7434970",
      "lng": "-45.5964445",
      "taxistas": []
    },
    {
      "id": "jordanense",
      "numero": "06",
      "regiao": "Abernéssia",
      "nome": "Ponto Jordanense",
      "endereco": "Av. Dr. Januário Miraglia, 836 - Abernéssia",
      "telefone": "",
      "mapa": "",
      "lat": "-22.7416045",
      "lng": "-45.5948344",
      "taxistas": []
    },
    {
      "id": "jaguaribe",
      "numero": "07",
      "regiao": "Jaguaribe",
      "nome": "Ponto Jaguaribe",
      "endereco": "Av. Dr. Januário Miraglia, 2765 - Jaguaribe",
      "telefone": "",
      "mapa": "",
      "lat": "-22.7293694",
      "lng": "-45.5823852",
      "taxistas": [
        {
          "nome": "Robson Tadeu",
          "carro": "Onix Sedan prata",
          "telefone": "(12) 99605-6692",
          "foto": "fotos/robson-tadeu.jpg"
        },
        {
          "nome": "Caio Lúcio",
          "carro": "Spin cinza chumbo, 7 lugares",
          "telefone": "(12) 99766-7846",
          "foto": "fotos/caio-lucio.jpg"
        }
      ]
    },
    {
      "id": "rodoviaria",
      "numero": "08",
      "regiao": "Jaguaribe",
      "nome": "Ponto Rodoviária",
      "endereco": "Terminal Rodoviário de Campos do Jordão",
      "telefone": "",
      "mapa": "",
      "lat": "-22.7247746",
      "lng": "-45.5801103",
      "taxistas": []
    },
    {
      "id": "capivari",
      "numero": "09",
      "regiao": "Capivari",
      "nome": "Ponto Capivari",
      "endereco": "R. Eng. Diogo José de Carvalho - Capivari",
      "telefone": "",
      "mapa": "",
      "lat": "-22.7183652",
      "lng": "-45.5668894",
      "taxistas": []
    }
  ],
  "pagamento": {
    "chavePix": "henriqueromeo97@gmail.com",
    "nomeRecebedor": "TaxiCampos",
    "cidadeRecebedor": "Campos Jordao",
    "valor": "20.00",
    "descricao": "Mensalidade TaxiCampos",
    "identificador": "TAXICAMPOS",
    "whatsappComprovante": "(12) 98820-1858"
  },
  "pagamentoApoiador": {
    "valor": "200.00",
    "descricao": "Apoio anual TaxiCampos",
    "identificador": "TAXICAMPOSAPOIO"
  },
  "contatoApoio": {
    "whatsapp": "(12) 98820-1858",
    "mensagem": "Olá! Vi o site TaxiCampos e gostaria de saber como minha empresa pode ser apoiadora do site."
  },
  "apoiadores": [
    {
      "nome": "GWG Telecom",
      "logo": "apoiadores/gwg-telecom.png",
      "descricao": "Provedor de internet em Campos do Jordão",
      "site": "https://gwgtelecom.com.br/"
    }
  ]
};
