from pathlib import Path
import json
from pypdf import PdfReader
from PIL import Image, ImageDraw
import pdfplumber
root=Path(__file__).resolve().parents[2]; tmp=root/'tmp/pdfs'
r=PdfReader(root/'output/pdf/Bao_cao_Oracle_Tra_Olong_De_24.pdf')
assert len(r.pages)>=15
assert len(r.attachments)>=50
assert not any('.env' in key for key in r.attachments)
fonts={}
for page in r.pages:
    for ref in page['/Resources']['/Font'].values():
        font=ref.get_object(); name=str(font.get('/BaseFont'))
        fd=font.get('/FontDescriptor')
        fonts[name]=bool(fd and fd.get_object().get('/FontFile2'))
assert all(v for k,v in fonts.items() if 'TimesNewRoman' in k)
imgs=sorted(tmp.glob('verified-*.png'))
assert len(imgs)==len(r.pages)
for start in range(0,len(imgs),12):
    sheet=Image.new('RGB',(960,1250),'#cccccc'); draw=ImageDraw.Draw(sheet)
    for j,path in enumerate(imgs[start:start+12]):
        im=Image.open(path); im.thumbnail((225,385)); x=10+j%4*240; y=15+j//4*415
        sheet.paste(im,(x,y)); draw.text((x,y+im.height+4),path.stem,fill='black')
    sheet.save(tmp/f'verified-contact-{start//12+1}.jpg')
with pdfplumber.open(root/'output/pdf/Bao_cao_Oracle_Tra_Olong_De_24.pdf') as doc:
    issues=[]
    for i,page in enumerate(doc.pages,1):
        bad=[c for c in page.chars if c['x0']<29 or c['x1']>582 or c['top']<10 or c['bottom']>837]
        if bad: issues.append(i)
    assert not issues, issues
result={'pages':len(r.pages),'attachments':len(r.attachments),'rendered_pages':len(imgs),'bounds_issues':issues,'fonts':fonts}
(tmp/'final-validation.json').write_text(json.dumps(result,ensure_ascii=False,indent=2),encoding='utf-8')
print(json.dumps(result))
