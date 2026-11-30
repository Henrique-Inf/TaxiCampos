import json, segno, datetime, os, html
pontos = json.load(open("pontos.json"))
W, H = 794, 1123
os.makedirs("out/project", exist_ok=True)

def caminho_qr(url):
    m = segno.make(url, error="q", micro=False).matrix
    partes = []
    for y, linha in enumerate(m):
        x = 0
        while x < len(linha):
            if linha[x]:
                ini = x
                while x < len(linha) and linha[x]: x += 1
                partes.append(f"M{ini} {y}h{x-ini}v1h-{x-ini}z")
            else:
                x += 1
    return len(m), "".join(partes)

LARGURAS = json.load(open("larguras.json"))  # largura de cada nome a 100px, medida com a fonte
def tamanho_nome(nome):
    return int(min(170, 682 * 0.97 / LARGURAS[nome] * 100))

def cartaz(p):
    nome = p["nome"].replace("Ponto ", "", 1)
    url = f"https://taxicampos.com.br/?qr={p['id']}#/ponto/{p['id']}"
    n, d = caminho_qr(url)
    e = html.escape
    end = p["endereco"].replace(" - " + p["regiao"], "")
    tam = tamanho_nome(nome)
    return f'''<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<title>Cartaz Ponto {p["numero"]} · {e(nome)}</title>
<script src="./support.js"></script>
</head>
<body>
<x-dc>
<helmet>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
<link href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@800;900&amp;family=Schibsted+Grotesk:wght@400;700&amp;display=swap" rel="stylesheet">
<style>
body{{margin:0}}
a{{color:#0E0D0B}}a:hover{{color:#3A3528}}
</style>
</helmet>
<div style="width: {W}px; height: {H}px; box-sizing: border-box; background: #FFC400; color: #0E0D0B; font-family: 'Schibsted Grotesk', system-ui, sans-serif; display: flex; flex-direction: column; overflow: hidden">
<div aria-hidden="true" style="height: 36px; flex-shrink: 0; background-color: #FFC400; background-image: conic-gradient(#0E0D0B 25%, transparent 0 50%, #0E0D0B 0 75%, transparent 0); background-size: 36px 36px"></div>
<div style="flex: 1; display: flex; flex-direction: column; justify-content: space-between; padding: 44px 56px 40px">
<div style="display: flex; align-items: center; justify-content: space-between">
<p style="margin: 0; display: flex; align-items: center; gap: 10px; font-family: 'Big Shoulders Display', sans-serif; font-weight: 900; font-size: 34px; letter-spacing: .01em; text-transform: uppercase"><span aria-hidden="true" style="width: 16px; height: 16px; border-radius: 50%; background: #0E0D0B; display: inline-block"></span>TaxiCampos</p>
<p style="margin: 0; font-weight: 700; font-size: 17px; letter-spacing: .08em; text-transform: uppercase">Campos do Jordão</p>
</div>
<div style="display: flex; flex-direction: column; gap: 6px">
<p style="margin: 0; font-weight: 700; font-size: 22px; letter-spacing: .14em; text-transform: uppercase">Ponto de táxi {p["numero"]}</p>
<h1 style="margin: 0; font-family: 'Big Shoulders Display', sans-serif; font-weight: 900; font-size: {tam}px; line-height: 1.02; padding-top: 6px; text-transform: uppercase; letter-spacing: -.005em; white-space: nowrap">{e(nome)}</h1>
<p style="margin: 6px 0 0; font-size: 22px; font-weight: 700">{e(p["regiao"])}</p>
</div>
<div style="background: #FFFFFF; border-radius: 28px; padding: 30px; display: flex; align-items: center; gap: 30px">
<svg viewBox="-2 -2 {n+4} {n+4}" width="300" height="300" role="img" aria-label="QR Code que abre a página do ponto {e(nome)} no TaxiCampos" style="flex-shrink: 0; display: block"><path d="{d}" fill="#0E0D0B" shape-rendering="crispEdges"></path></svg>
<div style="display: flex; flex-direction: column; gap: 14px">
<p style="margin: 0; font-family: 'Big Shoulders Display', sans-serif; font-weight: 900; font-size: 46px; line-height: .95; text-transform: uppercase">Aponte a câmera do celular</p>
<p style="margin: 0; font-size: 20px; line-height: 1.4">Veja os taxistas deste ponto e chame no WhatsApp ou ligue direto.</p>
<p style="margin: 0; font-size: 16px; line-height: 1.4; color: #3A3528"><span lang="en">Need a taxi? Scan to call a driver from this stand.</span></p>
</div>
</div>
<div style="display: flex; align-items: flex-end; justify-content: space-between; gap: 24px">
<p style="margin: 0; font-family: 'Big Shoulders Display', sans-serif; font-weight: 900; font-size: 52px; line-height: 1">taxicampos.com.br</p>
<p style="margin: 0; font-size: 15px; line-height: 1.35; text-align: right; max-width: 220px">{e(end)}</p>
</div>
</div>
<div aria-hidden="true" style="height: 36px; flex-shrink: 0; background-color: #FFC400; background-image: conic-gradient(#0E0D0B 25%, transparent 0 50%, #0E0D0B 0 75%, transparent 0); background-size: 36px 36px"></div>
</div>
</x-dc>
<script type="text/x-dc" data-dc-script data-props='{{"$preview":{{"width":{W},"height":{H}}}}}'>
class Component extends DCLogic {{
renderVals() {{
return {{}};
}}
}}
</script>
</body>
</html>
'''

arquivos = []
boards = {}
for i, p in enumerate(pontos):
    nomearq = "Main.dc.html" if i == 0 else f"Ponto-{p['numero']}.dc.html"
    arquivos.append(nomearq)
    open(f"out/project/{nomearq}", "w").write(cartaz(p))
    boards[nomearq] = {"x": (i % 3) * (W + 80), "y": (i // 3) * (H + 120), "w": W, "h": H,
                       "title": f"Ponto {p['numero']} · {p['nome'].replace('Ponto ', '', 1)}"}
agora = datetime.datetime.now(datetime.timezone.utc).strftime("%Y-%m-%dT%H:%M:%SZ")
canvas = {"v": 3, "createdOnFiles": {"v": 1, "at": agora}, "title": "Cartazes dos pontos — TaxiCampos",
          "launch": {"view": "canvas"}, "pages": [], "boards": boards, "order": arquivos,
          "notes": {"titulo": {"x": 0, "y": -300, "text": "Cartazes dos pontos (A4)", "kind": "title1", "maxW": 3 * W + 160}},
          "designSystems": []}
json.dump(canvas, open("out/project/canvas.json", "w"), ensure_ascii=False, indent=1)
for a in arquivos: print(a, os.path.getsize(f"out/project/{a}"))
print([ (p["nome"], tamanho_nome(p["nome"].replace("Ponto ","",1))) for p in pontos])
