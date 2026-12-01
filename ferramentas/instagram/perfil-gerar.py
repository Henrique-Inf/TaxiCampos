from playwright.sync_api import sync_playwright
F = "/home/claude/taxicampos/fontes/"
def pagina(fundo, tinta):
    return f"""<!doctype html><html><head><meta charset="utf-8"><style>
@font-face{{font-family:B;font-weight:900;src:url('file://{F}big-shoulders-display-latin-900-normal.woff2')}}
html,body{{margin:0}}
.q{{width:1080px;height:1080px;background:{fundo};display:grid;place-items:center;position:relative;overflow:hidden}}
.bloco{{display:flex;flex-direction:column;align-items:center;gap:22px}}
.xad{{height:44px;width:var(--w);background-image:conic-gradient({tinta} 25%,transparent 0 50%,{tinta} 0 75%,transparent 0);background-size:44px 44px}}
.l{{font-family:B;font-weight:900;color:{tinta};text-transform:uppercase;line-height:.8;white-space:nowrap;letter-spacing:-.005em}}
</style></head><body><div class="q"><div class="bloco" id="b">
<div class="xad"></div><div class="l" id="t1">Taxi</div><div class="l" id="t2">Campos</div><div class="xad"></div>
</div></div>
<script>
// as duas palavras com a mesma largura (bloco justificado), dentro do círculo do Instagram
const W=700; for (const id of ['t1','t2']) {{ const e=document.getElementById(id); e.style.fontSize='100px'; e.style.fontSize=(100*W/e.getBoundingClientRect().width)+'px'; }}
document.getElementById('b').style.setProperty('--w', W+'px');
</script></body></html>"""
with sync_playwright() as pw:
    b = pw.chromium.launch(args=["--allow-file-access-from-files"])
    pg = b.new_page(viewport={"width":1080,"height":1080})
    for nome, fundo, tinta in [("taxicampos-perfil-amarelo", "#FFC400", "#0E0D0B"), ("taxicampos-perfil-preto", "#0E0D0B", "#FFC400")]:
        open(f"{nome}.html","w").write(pagina(fundo, tinta))
        pg.goto(f"file:///home/claude/insta/{nome}.html"); pg.wait_for_timeout(500)
        print(nome, pg.evaluate("document.fonts.check('900 40px B')"), pg.evaluate("(()=>{const r=document.getElementById('b').getBoundingClientRect(); return [Math.round(r.top), Math.round(r.bottom), Math.round(r.left), Math.round(r.right)]})()"))
        pg.screenshot(path=f"{nome}.png")
    b.close()
# prévia em círculo, como aparece no Instagram
from PIL import Image, ImageDraw
prev = Image.new("RGB", (560, 300), (255,255,255))
for i, nome in enumerate(["taxicampos-perfil-amarelo", "taxicampos-perfil-preto"]):
    im = Image.open(f"{nome}.png").resize((240,240)); m = Image.new("L",(240,240),0); ImageDraw.Draw(m).ellipse((0,0,239,239), fill=255)
    prev.paste(im, (30 + i*280, 30), m)
    sm = Image.open(f"{nome}.png").resize((56,56)); m2 = Image.new("L",(56,56),0); ImageDraw.Draw(m2).ellipse((0,0,55,55), fill=255)
    prev.paste(sm, (122 + i*280, 236) if False else (30 + i*280 + 250, 30), m2) if False else None
prev.save("previa.png")
