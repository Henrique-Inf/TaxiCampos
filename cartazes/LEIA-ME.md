# Cartazes dos pontos (A4)

Um cartaz por ponto de táxi, com QR Code que abre a página do ponto no site
(`https://taxicampos.com.br/?qr=<ponto>#/ponto/<ponto>`). Cada leitura do QR
entra no contador de chamadas (`/relatorio.php`).

- `cartazes-todos-os-pontos.pdf`: os 9 cartazes num PDF só, uma página A4 cada.
- `ponto-NN-nome.pdf`: cada cartaz separado, para imprimir só um.
- `ponto-NN-nome.png`: imagem de cada cartaz (para mandar no WhatsApp, por exemplo).

Dica: na rua, plastifique ou imprima em adesivo vinil.

O quadro editável fica no Claude: https://claude.ai/artifact/HoBE95BZB3KYjqnagxG1eZ
O gerador está em `ferramentas/cartazes-gerar.py`.
