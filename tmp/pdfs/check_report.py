from pathlib import Path
import json, sys
sys.stdout.reconfigure(encoding='utf-8')
from PIL import Image, ImageDraw
import pdfplumber
from pypdf import PdfReader
root=Path(__file__).resolve().parents[2]; tmp=root/'tmp/pdfs'
pdf=root/'output/pdf/Bao_cao_Oracle_Tra_Olong_De_24.pdf'
pages=sorted(tmp.glob('final-*.png'))
for chunk in range(0,len(pages),12):
    sheet=Image.new('RGB',(960,1250),'#cfcfcf'); d=ImageDraw.Draw(sheet)
    for j,path in enumerate(pages[chunk:chunk+12]):
        im=Image.open(path); im.thumbnail((225,385))
        x=10+(j%4)*240; y=20+(j//4)*415
        sheet.paste(im,(x,y)); d.text((x,y+im.height+3),path.stem,fill='black')
    sheet.save(tmp/f'final-contact-{chunk//12+1}.jpg')
stats=[]
with pdfplumber.open(pdf) as doc:
    for i,page in enumerate(doc.pages,1):
        text=page.extract_text() or ''
        bad=[c for c in page.chars if c['x0']<29 or c['x1']>582 or c['top']<10 or c['bottom']>837]
        stats.append({'page':i,'chars':len(text),'first':text[:130],'bounds_issues':len(bad)})
reader=PdfReader(pdf)
print(json.dumps({'pages':len(reader.pages),'attachments':len(reader.attachments),'stats':stats},ensure_ascii=False,indent=2))
(tmp/'qa.json').write_text(json.dumps(stats,ensure_ascii=False,indent=2),encoding='utf-8')
