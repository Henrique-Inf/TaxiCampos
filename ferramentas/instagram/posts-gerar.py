import json, html, sys
from playwright.sync_api import sync_playwright
F = "/home/claude/taxicampos/fontes/"
taxistas = json.load(open("taxistas.json"))
import os, re
def foto_html(t):
    arq = f"/home/claude/posts/foto-{t['arquivo']}.jpg"
    if os.path.exists(arq):
        return f'<img class="foto" src="file://{arq}" alt="">'
    ini = "".join(p[0] for p in re.findall(r"[^\W\d_]+", t["nome"])[:2]).upper()
    return f'<div class="foto foto--ini">{html.escape(ini)}</div>'
def post(t):
    e = html.escape
    partes = t["nome"].split()
    l1, l2 = partes[0], " ".join(partes[1:])
    return f"""<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><style>
@font-face{{font-family:B;font-weight:900;src:url('file://{F}big-shoulders-display-latin-900-normal.woff2')}}
@font-face{{font-family:S;font-weight:400;src:url('file://{F}schibsted-grotesk-latin-400-normal.woff2')}}
@font-face{{font-family:S;font-weight:700;src:url('file://{F}schibsted-grotesk-latin-700-normal.woff2')}}
html,body{{margin:0}}
.p{{width:1080px;height:1350px;background:#FFC400;color:#0E0D0B;font-family:S;display:flex;flex-direction:column;overflow:hidden}}
.x{{height:48px;flex:none;background-image:conic-gradient(#0E0D0B 25%,transparent 0 50%,#0E0D0B 0 75%,transparent 0);background-size:48px 48px}}
.c{{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:space-between;padding:56px 72px 52px;text-align:center}}
.topo{{width:100%;display:flex;justify-content:space-between;align-items:center}}
.marca{{display:flex;align-items:center;gap:12px;font-family:B;font-weight:900;font-size:44px;text-transform:uppercase}}
.marca i{{width:20px;height:20px;border-radius:50%;background:#0E0D0B;display:inline-block}}
.cidade{{font-weight:700;font-size:22px;letter-spacing:.1em;text-transform:uppercase}}
.selo{{display:inline-block;background:#0E0D0B;color:#FFC400;font-weight:700;font-size:26px;letter-spacing:.14em;text-transform:uppercase;padding:14px 28px;border-radius:999px}}
.foto{{width:400px;height:400px;border-radius:50%;object-fit:cover;border:12px solid #0E0D0B;box-shadow:0 0 0 10px #FFFFFF}}
.foto--ini{{box-sizing:border-box;background:#0E0D0B;color:#FFC400;display:grid;place-items:center;font-family:B;font-weight:900;font-size:190px;line-height:1}}
.nome{{font-family:B;font-weight:900;text-transform:uppercase;line-height:.92;margin:0}}
.nome span{{display:block}}
.nome span+span{{margin-top:.16em}}
.info{{display:flex;flex-direction:column;gap:10px;font-size:32px;line-height:1.25}}
.info b{{font-weight:700}}
.tel{{font-family:B;font-weight:900;font-size:64px;line-height:1;letter-spacing:.01em}}
.rodape{{width:100%;display:flex;justify-content:space-between;align-items:flex-end}}
.site{{font-family:B;font-weight:900;font-size:56px;line-height:1}}
.chame{{font-size:22px;font-weight:700;text-align:right;line-height:1.3}}
</style></head><body><div class="p"><div class="x"></div><div class="c">
<div class="topo"><div class="marca"><i></i>TaxiCampos</div><div class="cidade">Campos do Jordão</div></div>
<div class="selo">Novo taxista no site</div>
{foto_html(t)}
<h1 class="nome" id="nome"><span>{e(l1)}</span>{f'<span>{e(l2)}</span>' if l2 else ''}</h1>
<div class="info"><div>Ponto {e(t['numero'])} · <b>{e(t['ponto'])}</b> &nbsp;|&nbsp; Carro: <b>{e(t['carro'])}</b></div></div>
<div class="tel">{e(t['telefone'])}</div>
<div class="rodape"><div class="site">taxicampos.com.br</div><div class="chame">Chame no WhatsApp<br>ou ligue direto</div></div>
</div><div class="x"></div></div>
<script>
// nome grande, cabendo na largura (máx. 150px de altura de letra)
const n=document.getElementById('nome'); let s=136; n.style.fontSize=s+'px';
while ([...n.children].some(c=>c.getBoundingClientRect().width>900) && s>60) {{ s-=4; n.style.fontSize=s+'px'; }}
</script></body></html>"""
with sync_playwright() as pw:
    b = pw.chromium.launch(args=["--allow-file-access-from-files"])
    pg = b.new_page(viewport={"width":1080,"height":1350})
    for t in taxistas:
        open(f"post-{t['arquivo']}.html","w").write(post(t))
        pg.goto(f"file:///home/claude/posts/post-{t['arquivo']}.html"); pg.wait_for_timeout(600)
        ok = pg.evaluate("""(()=>{const c=document.querySelector('.c'); return {fontes: document.fonts.check('900 40px B') && document.fonts.check('700 20px S'), transborda: c.scrollHeight > c.clientHeight + 1, nome: getComputedStyle(document.getElementById('nome')).fontSize}})()""")
        pg.screenshot(path=f"taxicampos-post-{t['arquivo']}.png")
        print(t["arquivo"], ok)
    b.close()
