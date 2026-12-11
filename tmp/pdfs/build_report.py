from pathlib import Path
import re, html, textwrap, hashlib, json
from reportlab.pdfgen import canvas
from reportlab.platypus import BaseDocTemplate, PageTemplate, Frame, Paragraph, Spacer, PageBreak, Table, TableStyle, Image, KeepTogether, CondPageBreak
from reportlab.platypus.tableofcontents import TableOfContents
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER, TA_JUSTIFY, TA_LEFT
from reportlab.lib.pagesizes import A4
from reportlab.lib.units import mm
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from PIL import Image as PILImage, ImageOps, ImageDraw, ImageFont
from pypdf import PdfReader, PdfWriter

ROOT=Path(__file__).resolve().parents[2]
TMP=ROOT/'tmp/pdfs'; OUT=ROOT/'output/pdf'; OUT.mkdir(parents=True,exist_ok=True)
for name, file in [('TNR','times.ttf'),('TNRB','timesbd.ttf'),('TNRI','timesi.ttf'),('TNRBI','timesbi.ttf')]:
    pdfmetrics.registerFont(TTFont(name, 'C:/Windows/Fonts/'+file))
pdfmetrics.registerFontFamily('TNR',normal='TNR',bold='TNRB',italic='TNRI',boldItalic='TNRBI')
PAGE_W,PAGE_H=A4
WIDTH=PAGE_W-50*mm
styles={
 'body':ParagraphStyle('Body',fontName='TNR',fontSize=13,leading=19,alignment=TA_JUSTIFY,spaceAfter=8,allowWidows=0,allowOrphans=0),
 'h1':ParagraphStyle('Heading1',fontName='TNRB',fontSize=16,leading=21,spaceAfter=14,keepWithNext=True),
 'h2':ParagraphStyle('Heading2',fontName='TNRB',fontSize=14,leading=19,spaceBefore=11,spaceAfter=8,keepWithNext=True),
 'h3':ParagraphStyle('Heading3',fontName='TNRB',fontSize=13,leading=18,spaceBefore=8,spaceAfter=5,keepWithNext=True),
 'cell':ParagraphStyle('Cell',fontName='TNR',fontSize=13,leading=16.5,spaceAfter=0),
 'headcell':ParagraphStyle('HeadCell',fontName='TNRB',fontSize=13,leading=16.5),
 'caption':ParagraphStyle('Caption',fontName='TNRI',fontSize=13,leading=17,alignment=TA_CENTER,spaceBefore=6,spaceAfter=12),
 'center':ParagraphStyle('Center',fontName='TNR',fontSize=13,leading=20,alignment=TA_CENTER,spaceAfter=9),
 'cover':ParagraphStyle('Cover',fontName='TNRB',fontSize=19,leading=27,alignment=TA_CENTER,spaceAfter=12),
 'code':ParagraphStyle('Code',fontName='TNR',fontSize=13,leading=16.5,spaceAfter=0,leftIndent=8,rightIndent=6),
}
story=[]; figures=0
def esc(s): return html.escape(str(s)).replace('\u2011','-').replace('\u2013','-').replace('\u2014','-')
def fmt(s):
    s=esc(s)
    s=re.sub(r'`([^`]+)`',lambda m:'<b>'+m[1]+'</b>',s)
    s=re.sub(r'\*\*([^*]+)\*\*',r'<b>\1</b>',s)
    return s
def p(s,style='body'): story.append(Paragraph(fmt(s),styles[style]))
def h(s,level=2):
    if level==1 and story: story.append(PageBreak())
    if level==3: story.append(CondPageBreak(120))
    story.append(Paragraph(esc(s),styles['h'+str(level)]))
def table(headers, rows, widths=None):
    data=[[Paragraph(fmt(x),styles['headcell']) for x in headers]]+[[Paragraph(fmt(x),styles['cell']) for x in row] for row in rows]
    if widths: widths=[WIDTH*w/sum(widths) for w in widths]
    t=Table(data,colWidths=widths or [WIDTH/len(headers)]*len(headers),repeatRows=1,hAlign='LEFT')
    t.setStyle(TableStyle([('VALIGN',(0,0),(-1,-1),'TOP'),('BACKGROUND',(0,0),(-1,0),colors.HexColor('#eeeeee')),('GRID',(0,0),(-1,-1),.45,colors.HexColor('#999999')),('LEFTPADDING',(0,0),(-1,-1),6),('RIGHTPADDING',(0,0),(-1,-1),6),('TOPPADDING',(0,0),(-1,-1),6),('BOTTOMPADDING',(0,0),(-1,-1),6)]))
    story.extend([t,Spacer(1,9)])
def code(s):
    # Keep the requested 13-point type. Long source lines wrap for print only.
    lines=[]
    for line in s.strip().splitlines():
        if not line.strip(): lines.append(''); continue
        indent=len(line)-len(line.lstrip())
        current=''
        for word in line.expandtabs(4).split(' '):
            candidate=(current+' '+word) if current else word
            if pdfmetrics.stringWidth(candidate,'TNR',13)>WIDTH-25:
                lines.append(current); current=' '*min(indent+4,12)+word
            else: current=candidate
        lines.append(current)
    paragraphs=[]
    for i,line in enumerate(lines):
        style=styles['code']
        if i<2 or len(lines)-4<=i<len(lines)-1:
            style=ParagraphStyle('CodeLinked',parent=style,keepWithNext=True)
        paragraphs.append(Paragraph(esc(line).replace(' ','&#160;') or '&#160;',style))
    story.extend(paragraphs)
    story.append(Spacer(1,9))
def figure(path, caption, maxheight=145*mm, crop=None):
    global figures
    path=ROOT/path
    if crop:
        im=PILImage.open(path); im=im.crop(crop); cp=TMP/(path.stem+'-crop.png'); im.save(cp); path=cp
    im=PILImage.open(path); w,hh=im.size; ratio=min(WIDTH/w,maxheight/hh)
    figures+=1
    story.append(KeepTogether([Image(str(path),width=w*ratio,height=hh*ratio),Paragraph(esc(f'Hình {figures}. '+caption),styles['caption'])]))
def numbered(items):
    for i,item in enumerate(items,1): p(f'{i}. {item}')
def read(path): return (ROOT/path).read_text(encoding='utf-8-sig')

def log_excerpt(name, sources):
    font=ImageFont.truetype('C:/Windows/Fonts/consola.ttf',24)
    titlefont=ImageFont.truetype('C:/Windows/Fonts/timesbd.ttf',27)
    lines=[]
    for file, selector in sources:
        raw=read('docs/oracle/evidence/'+file)
        picked=selector(raw)
        lines.append(file)
        for line in picked.splitlines():
            if not line.strip(): continue
            line=line.expandtabs(4).rstrip()
            lines.extend(textwrap.wrap(line,width=72,replace_whitespace=False,drop_whitespace=False) or [''])
        lines.append('')
    width=max(800,max(font.getlength(line) for line in lines)+44)
    img=PILImage.new('RGB',(int(width),int(83+len(lines)*32)), 'white')
    draw=ImageDraw.Draw(img); draw.rectangle((0,0,width,57),fill='#eeeeee')
    draw.text((20,14),'TRÍCH ĐOẠN LOG THỰC THI - 20/11/2026',font=titlefont,fill='black')
    for i,line in enumerate(lines): draw.text((22,74+i*32),line,font=font,fill='black')
    path=TMP/(name+'.png'); img.save(path)
    return path

snippets={}
snippets['queries']=log_excerpt('excerpt-queries', [('phase-03-queries.txt',lambda x:x[x.index('=== Q10.'):x.index('=== Q12.')])])
snippets['instance']=log_excerpt('excerpt-instance', [('phase-04-01-instance.txt',lambda x:'\n'.join(line for line in x.splitlines() if line.startswith(('INSTANCE_NAME','FREE','NAME ','PRODUCTS_READ','EXPECTED ORA-16000')) or re.match(r'^\s+7\s*$',line)))])
snippets['tablespace']=log_excerpt('excerpt-tablespace', [('phase-04-02-tablespace-online.txt',lambda x:x[x.index('TABLESPACE_NAME'):])])
snippets['role']=log_excerpt('excerpt-role', [('phase-04-03-role-access.txt',lambda x:x[x.index('CONNECTED_USER'):x.index('PL/SQL')])])
snippets['recovery']=log_excerpt('excerpt-recovery', [('phase-04-04-rman-restore.txt',lambda x:x[x.index('Finished restore'):]),('phase-04-04-recovered.txt',lambda x:x[x.index('        ID NOTE'):x.index('PL/SQL procedure',x.index('        ID NOTE'))])])
snippets['pump']=log_excerpt('excerpt-pump', [('phase-04-05-import-verified.txt',lambda x:x[x.index('PRODUCT_CATEGORIES:'):x.index('PL/SQL procedure',x.index('PRODUCT_CATEGORIES:'))])])

class Report(BaseDocTemplate):
    def __init__(self,path):
        super().__init__(str(path),pagesize=A4,leftMargin=30*mm,rightMargin=20*mm,topMargin=24*mm,bottomMargin=23*mm,title='Đề 24 - Cơ sở dữ liệu website trà Olong',author='Nhóm thực hiện đề số 24',subject='Bài tập lớn môn Công nghệ Oracle',allowSplitting=1)
        frame=Frame(self.leftMargin,self.bottomMargin,self.width,self.height,id='normal',leftPadding=0,rightPadding=0,topPadding=0,bottomPadding=0)
        self.addPageTemplates(PageTemplate(id='normal',frames=[frame],onPage=self.draw_page))
    def draw_page(self,c,doc):
        if doc.page==1: return
        c.saveState(); c.setFont('TNR',10); c.setFillColor(colors.HexColor('#555555'))
        c.drawString(30*mm,PAGE_H-15*mm,'CÔNG NGHỆ ORACLE | ĐỀ SỐ 24')
        c.drawRightString(PAGE_W-20*mm,PAGE_H-15*mm,'Website trà Olong')
        c.setStrokeColor(colors.HexColor('#bbbbbb')); c.setLineWidth(.4); c.line(30*mm,PAGE_H-17*mm,PAGE_W-20*mm,PAGE_H-17*mm)
        c.setFont('TNR',13); c.setFillColor(colors.black); c.drawCentredString(PAGE_W/2,12*mm,str(doc.page-1)); c.restoreState()
    def afterFlowable(self,f):
        if isinstance(f,Paragraph) and f.style.name in ('Heading1','Heading2'):
            level=0 if f.style.name=='Heading1' else 1
            text=f.getPlainText(); key='bookmark-'+hashlib.sha1(text.encode()).hexdigest()[:16]
            self.canv.bookmarkPage(key); self.canv.addOutlineEntry(text,key,level=level,closed=False)
            self.notify('TOCEntry',(level,text,self.page-1,key))

# Cover
p('TRƯỜNG ĐẠI HỌC GIAO THÔNG VẬN TẢI','center')
p('KHOA CÔNG NGHỆ THÔNG TIN','center')
story.append(Spacer(1,20*mm)); p('BÁO CÁO BÀI TẬP LỚN','cover'); p('MÔN HỌC: CÔNG NGHỆ ORACLE','center')
story.append(Spacer(1,12*mm)); p('ĐỀ SỐ 24','cover')
p('XÂY DỰNG CƠ SỞ DỮ LIỆU HỆ THỐNG WEBSITE GIỚI THIỆU VÀ BÁN CÁC SẢN PHẨM TRÀ THƯƠNG HIỆU OLONG','cover')
story.append(Spacer(1,15*mm)); p('Giảng viên hướng dẫn: Nguyễn Việt Hưng')
p('Lớp: CNTT2  Nhóm: ......................................')
table(['STT','Họ và tên sinh viên','Mã sinh viên'],[
    ['1','Nguyễn Bá Thịnh','V526103'],
    ['2','Nguyễn Công Thưởng','V526104'],
    ['3','Phùng Thái Sơn','V526085'],
    ['4','Lê Đình Thắng','V526102'],
],[1,4,3])
story.append(Spacer(1,8*mm)); p('Năm học 2025 - 2026','center'); p('Bản tổng hợp kỹ thuật ngày 21/11/2026','center')
story.append(PageBreak())
p('MỤC LỤC','cover')
toc=TableOfContents(); toc.levelStyles=[ParagraphStyle('TOC0',fontName='TNRB',fontSize=13,leading=17,spaceBefore=5,rightIndent=18),ParagraphStyle('TOC1',fontName='TNR',fontSize=13,leading=16,leftIndent=14,rightIndent=18,spaceBefore=0)]
story.append(toc)

h('1. GIỚI THIỆU ĐỀ TÀI VÀ YÊU CẦU',1)
h('1.1. Bối cảnh và mục tiêu')
p('Đề số 24 yêu cầu xây dựng cơ sở dữ liệu cho website giới thiệu và bán sản phẩm trà thương hiệu Olong. Hệ thống cần lưu trữ thông tin trà, khách hàng và đơn mua; đồng thời có ứng dụng kết nối Oracle để minh họa việc khai thác và cập nhật dữ liệu [1].')
p('Mục tiêu của nhóm là xây dựng một mô hình dữ liệu nhất quán, có ràng buộc rõ ràng, dựng lại được bằng script và minh họa được các nội dung quản trị Oracle. Laravel cung cấp giao diện cửa hàng và quản trị; Oracle là nơi lưu trữ dữ liệu của ứng dụng. Luồng minh họa chính là xem trà, chọn sản phẩm, đặt hàng và admin xử lý đơn.')
h('1.2. Đối chiếu với yêu cầu chấm điểm')
table(['Nội dung trong đề','Điểm','Phần thể hiện trong báo cáo'],[
('Giới thiệu đề tài, thực thể và quan hệ','0,5','Chương 1 và 2; ERD, từ điển dữ liệu.'),
('Tạo CSDL, khóa, ràng buộc; user và tablespace mới; ít nhất 5 bản ghi mỗi bảng','2,5','Chương 3; bộ script 00-03 và dữ liệu mẫu.'),
('Ít nhất 10 truy vấn cơ bản, lồng, nhóm và thống kê','1','Chương 4 trình bày 15 truy vấn đã chạy.'),
('Minh họa quản trị Oracle','5','Chương 5: instance, datafile, phân quyền, RMAN, Data Pump.'),
('Ứng dụng web kết nối Oracle','1','Chương 6: Laravel, giỏ hàng, đặt hàng và quản trị.')],[5,1,5])
p('Đề ưu tiên Oracle APEX và chấp nhận công nghệ PHP. Dự án sử dụng Laravel, một framework PHP, để tận dụng giao diện quản trị sẵn có. Các nội dung quản trị Oracle được trình bày riêng và vẫn là phần trọng tâm của bài tập lớn [1].')
h('1.3. Phạm vi chức năng')
table(['Tác nhân','Chức năng thực hiện'],[
('Khách mua trà','Xem danh sách và chi tiết trà; lọc danh mục, tìm tên; thêm, sửa hoặc xóa dòng giỏ; nhập thông tin nhận hàng; đặt COD và xem kết quả.'),
('Quản trị viên','Đăng nhập; thêm, sửa sản phẩm và ảnh; cập nhật giá và tồn; ngừng bán hoặc xóa sản phẩm chưa phát sinh đơn; xem và chuyển trạng thái đơn.'),
('Người quản trị Oracle','Tạo schema, tablespace; kiểm tra ràng buộc; chạy truy vấn; thực hành trạng thái instance, cấp quyền, sao lưu/phục hồi và export/import.')],[3,8])
p('Mỗi mã sản phẩm biểu diễn một quy cách đóng gói. Bản demo dùng thanh toán khi nhận hàng (COD), miễn phí giao hàng, không tích hợp cổng thanh toán hoặc đơn vị vận chuyển. Số điện thoại được dùng để tái sử dụng thông tin khách liên hệ; đây không phải cơ chế xác minh danh tính khách.')
h('1.4. Nguồn minh chứng và quy ước số liệu')
p('Báo cáo tổng hợp từ mã nguồn, script và các log thực thi trong dự án [2]. Kết quả truy vấn và thực hành quản trị được ghi ngày 20/11/2026. Ảnh quản trị là ảnh dựng từ log SQL*Plus, RMAN và Data Pump đã chạy, có ghi nguồn; các ảnh giao diện web là ảnh chụp trình duyệt thực tế. Không sử dụng ảnh giả lập kết quả thực thi.')
p('Dữ liệu mẫu ban đầu có 5 danh mục, 7 sản phẩm, 5 khách, 6 đơn và 8 dòng hàng. Bộ 15 truy vấn ở chương 4 dùng đúng mốc dữ liệu này. Sau lượt đặt thử trên web, cơ sở dữ liệu có thêm một khách, một đơn và hai dòng hàng. Vì vậy các số đếm ở từng mốc có thể khác nhau mà vẫn nhất quán.')

h('2. PHÂN TÍCH NGHIỆP VỤ VÀ THIẾT KẾ DỮ LIỆU',1)
h('2.1. Luồng xử lý nghiệp vụ')
numbered(['Khách mở danh sách trà đang bán, lọc theo danh mục hoặc tìm theo tên. Sản phẩm hết tồn có thể hiển thị nhưng không được đặt vượt số lượng còn lại.',
'Khách thêm sản phẩm vào giỏ lưu trong session Laravel. Thêm vào giỏ chưa trừ tồn kho. Các lần thêm cùng sản phẩm được gộp vào một dòng.',
'Khi đặt hàng, server kiểm tra lại giá, trạng thái mở bán và tồn. Nếu giá đã thay đổi, khách phải tải lại bước thanh toán để xác nhận giá mới.',
'Hệ thống tìm hoặc tạo khách theo số điện thoại chuẩn hóa, tạo đầu đơn và chi tiết, lưu giá tại lúc đặt và trừ tồn trong cùng giao dịch Oracle.',
'Admin xác nhận, giao và hoàn tất đơn. Hủy đơn ở trạng thái cho phép sẽ hoàn tồn trong cùng giao dịch; thao tác gửi lại không hoàn tồn lần hai.'])
h('2.2. Trạng thái đơn hàng')
table(['Trạng thái','Ý nghĩa','Chuyển tiếp hợp lệ'],[
('PENDING','Mới đặt; đã trừ tồn khả dụng.','CONFIRMED hoặc CANCELLED'),('CONFIRMED','Đã xác nhận thông tin giao hàng.','SHIPPING hoặc CANCELLED'),('SHIPPING','Đang giao cho khách.','COMPLETED'),('COMPLETED','Giao thành công, thu COD; có completed_at.','Kết thúc'),('CANCELLED','Đã hủy và hoàn tồn.','Kết thúc')],[3,5,4])
p('Oracle CHECK giới hạn tập trạng thái và quan hệ giữa completed_at với ordered_at. Quy tắc chuyển từ trạng thái cũ sang trạng thái mới được thực thi trong OrderService, dưới khóa dòng đơn. Đây là hai lớp bảo vệ bổ sung cho nhau.')
h('2.3. Các thực thể và quan hệ')
table(['Thực thể','Vai trò'],[('PRODUCT_CATEGORIES','Danh mục trà, tên và slug.'),('PRODUCTS','Mã bán hàng, nội dung giới thiệu, giá hiện hành và tồn.'),('CUSTOMERS','Khách liên hệ, tra cứu duy nhất theo số điện thoại.'),('ORDERS','Đầu đơn, thông tin người nhận, thời điểm và trạng thái.'),('ORDER_ITEMS','Dòng hàng, số lượng và tên/giá đã chốt lúc đặt.')],[4,7])
p('PRODUCT_CATEGORIES liên kết 1-n với PRODUCTS; CUSTOMERS liên kết 1-n với ORDERS. ORDERS và PRODUCTS có quan hệ nhiều-nhiều được phân rã qua ORDER_ITEMS. Mỗi dòng hàng bắt buộc thuộc một đơn và một sản phẩm.')
p('Một đơn hợp lệ phải có ít nhất một dòng hàng. Khóa ngoại chỉ bảo đảm dòng con tham chiếu đầu đơn có thật; điều kiện có tối thiểu một dòng được bảo đảm bằng kiểm tra giỏ và giao dịch đặt hàng của ứng dụng.')
story.append(PageBreak()); h('Sơ đồ thực thể - liên kết (ERD)',3)
figure(Path('docs/oracle/phase-01-erd.png'),'ERD năm thực thể nghiệp vụ. PK: khóa chính; UK: duy nhất; FK: khóa ngoại.',maxheight=215*mm)
h('2.4. Lược đồ quan hệ và từ điển dữ liệu')
p('Tất cả cột bắt buộc NOT NULL, trừ những cột ghi rõ được rỗng. Các khóa chính dùng NUMBER(18,0) với identity bắt đầu từ 1000 cho dữ liệu phát sinh tự động; dữ liệu mẫu sử dụng các mã nhỏ hơn. Giá là số nguyên VND. Thời gian lưu UTC và được đổi sang giờ Việt Nam khi hiển thị.')
design=read('docs/oracle/phase-01-design.md')
for m in re.finditer(r'### `([^`]+)`\s*\n\n(.*?)(?=\n### |\n## |\Z)',design,re.S):
    title,block=m.groups()
    rows=[]
    for line in block.splitlines():
        if line.startswith('|'):
            cells=[x.strip() for x in line.strip('|').split('|')]
            if len(cells)==3 and cells[0] not in ('Cột','---'): rows.append(cells)
    if rows:
        h(title,3); table(['Cột','Kiểu Oracle','Khóa và ý nghĩa'],rows,[3,4,6])
h('2.5. Ràng buộc và bảo toàn lịch sử')
table(['Quy tắc','Nơi thực hiện'],[
('Khóa chính, bốn khóa ngoại và các giá trị duy nhất','Oracle PK/FK/UQ bảo vệ định danh, slug, SKU, điện thoại khách và mã đơn.'),
('Giá, khối lượng, số lượng đặt dương; tồn không âm','CHECK trên các cột; is_active chỉ nhận 0 hoặc 1.'),
('Một sản phẩm một dòng trong mỗi đơn','UNIQUE(order_id, product_id) và giỏ gộp sản phẩm.'),
('Điện thoại 10 chữ số, bắt đầu bằng 0','Laravel chuẩn hóa tiền tố +84; Oracle kiểm tra REGEXP_LIKE.'),
('Đơn và tồn cập nhật đồng bộ','DB::transaction và SELECT FOR UPDATE trên sản phẩm.'),
('Giữ giá lịch sử','ORDER_ITEMS lưu product_name và unit_price tại thời điểm mua.'),
('Giữ đơn khi sản phẩm ngừng bán','FK chặn xóa cha có tham chiếu; admin chuyển is_active về 0.'),
('Hủy và hoàn tồn một lần','Khóa đầu đơn, kiểm tra trạng thái rồi hoàn tồn trong giao dịch.')],[5,7])
p('Tổng đơn không lưu lặp ở ORDERS mà được tính bằng SUM(quantity * unit_price). Việc tách danh mục và dòng đơn giảm lặp dữ liệu. Tên sản phẩm, giá và thông tin giao hàng lưu tại đơn là dữ liệu lịch sử có chủ đích, giúp hóa đơn không thay đổi khi cập nhật thông tin hiện hành.')

h('3. XÂY DỰNG CƠ SỞ DỮ LIỆU ORACLE',1)
h('3.1. Môi trường triển khai')
table(['Thành phần','Cấu hình sử dụng'],[
('Oracle','Oracle AI Database 26ai Free, Release 23.26.3.0.0; PDB FREEPDB1.'),('CSDL website','Container olong-oracle; host 127.0.0.1, cổng Windows 1522.'),('CSDL thực hành','Container olong-oracle-lab; cổng 1523; volume riêng.'),('Chủ sở hữu và vùng lưu trữ','User OLONG_APP, tablespace OLONG_DATA.'),('Ứng dụng','Laravel 10, PHP 8.2.12, OCI8, Oracle Instant Client 19.32.'),('Thư viện kết nối','yajra/laravel-oci8 10.6.0; yajra/pdo-via-oci8 3.9.0.')],[4,8])
p('Năm bảng nghiệp vụ nằm trong schema mới và tablespace mới theo yêu cầu. Ứng dụng còn có các bảng CMS, tài khoản và phân quyền từ giao diện quản trị; do đó số bảng toàn schema có thể lớn hơn năm. Phần export/import của lab chỉ tập trung vào năm bảng nghiệp vụ của đề tài.')
h('3.2. Tạo tablespace và user mới')
p('Script 00-create-owner.sql chạy bằng SYSDBA hoặc SYSTEM trong PDB có thể ghi. Script kiểm tra không ở CDB$ROOT/PDB$SEED và dừng nếu user hoặc tablespace đã tồn tại. Mật khẩu nhập ẩn, không đưa vào báo cáo. Nếu đã cấu hình Oracle Managed Files, Oracle tự chọn vị trí datafile; nếu chưa, script suy ra thư mục từ datafile SYSTEM.')
code('''CREATE TABLESPACE OLONG_DATA
  DATAFILE '<duong_dan_hop_le>/olong_data01.dbf'
  SIZE 64M AUTOEXTEND ON NEXT 16M MAXSIZE 512M;
CREATE USER OLONG_APP IDENTIFIED BY <mat_khau_nhap_an>
  DEFAULT TABLESPACE OLONG_DATA
  TEMPORARY TABLESPACE TEMP
  QUOTA 256M ON OLONG_DATA;
GRANT CREATE SESSION, CREATE TABLE,
  CREATE SEQUENCE, CREATE TRIGGER TO OLONG_APP;''')
p('Đoạn trên trình bày cấu hình chính; các giá trị trong dấu <...> là chỗ cần thay và không phải câu lệnh chạy nguyên văn. Script gốc đính kèm xử lý đường dẫn và mật khẩu. OLONG_APP dùng để ứng dụng truy cập nghiệp vụ; website không kết nối bằng SYSDBA.')
h('3.3. Tạo bảng, khóa và chỉ mục')
p('Sau khi kết nối bằng OLONG_APP, chạy 01-create-schema.sql. Các bảng được chỉ định TABLESPACE OLONG_DATA, bao gồm vùng lưu CLOB của PRODUCTS.description. Script dùng NOT NULL, CHECK, PRIMARY KEY, UNIQUE và FOREIGN KEY ngay trong DDL. Toàn bộ DDL có trong phụ lục A và tệp đính kèm PDF.')
code('''CREATE INDEX ix_products_category
  ON products(category_id) TABLESPACE olong_data;
CREATE INDEX ix_orders_customer
  ON orders(customer_id) TABLESPACE olong_data;
CREATE INDEX ix_order_items_product
  ON order_items(product_id) TABLESPACE olong_data;''')
p('Ba chỉ mục bổ sung phục vụ truy cập theo khóa ngoại. UNIQUE(order_id, product_id) cũng hỗ trợ tìm dòng hàng theo order_id. Không tạo thêm cột tổng tiền để tránh sai lệch giữa đầu đơn và chi tiết.')
h('3.4. Dữ liệu mẫu và kiểm tra sau khởi tạo')
table(['Bảng','Số bản ghi ban đầu','Mục đích minh họa'],[
('PRODUCT_CATEGORIES','5','Trà xanh, rang, đậm, ướp hương và quà tặng.'),('PRODUCTS','7','Có trà đang bán, hết tồn và ngừng bán.'),('CUSTOMERS','5','Có khách đã mua hoàn tất và khách chưa hoàn tất.'),('ORDERS','6','Đủ năm trạng thái; hai đơn COMPLETED.'),('ORDER_ITEMS','8','Đơn nhiều dòng và giá tại lúc mua khác giá hiện hành.')],[4,2,6])
p('Script 02-seed-data.sql nạp dữ liệu theo thứ tự cha trước, con sau và commit khi hoàn tất. Mỗi bảng đạt ít nhất năm bản ghi. Sau đó 03-verify-schema.sql kiểm tra chủ sở hữu, PDB, tablespace, ràng buộc và số dòng.')
code('''SELECT SYS_CONTEXT('USERENV','SESSION_USER') AS schema_user,
       SYS_CONTEXT('USERENV','CON_NAME') AS pdb FROM dual;
SELECT table_name, tablespace_name FROM user_tables
WHERE table_name IN ('PRODUCT_CATEGORIES','PRODUCTS',
  'CUSTOMERS','ORDERS','ORDER_ITEMS');
SELECT constraint_name, constraint_type, status
FROM user_constraints
WHERE table_name = 'ORDER_ITEMS';''')
h('3.5. Kết nối Laravel qua OCI8')
p('Kết nối mặc định trong dự án dùng oracle. Cấu hình lấy từ .env: DB_HOST=127.0.0.1, DB_PORT=1522, DB_SERVICE_NAME=FREEPDB1 và DB_USERNAME=OLONG_APP. DB_PASSWORD giữ ở máy chạy, không đưa vào tài liệu. Các truy vấn Eloquent được Yajra chuyển sang cú pháp Oracle.')
code('''.\\scripts\\php-oracle.ps1 artisan serve \
  --host=127.0.0.1 --port=8092 --no-reload''')
p('Lệnh khởi động thực tế nhập trên một dòng. Wrapper php-oracle.ps1 bổ sung thư mục Oracle Instant Client vào PATH và nạp OCI8 cho PHP cùng tiến trình con. Lỗi Undefined constant "Yajra\\Pdo\\OCI_DEFAULT" gặp khi PHP phục vụ web chưa nạp OCI8; xử lý bằng cách chạy đúng wrapper và kiểm tra php --ri oci8 trong cùng môi trường PHP. Không sửa vendor hoặc tự định nghĩa hằng OCI_DEFAULT.')

h('4. BỘ TRUY VẤN SQL VÀ KẾT QUẢ',1)
h('4.1. Cách chạy và nguyên tắc tính toán')
p('Bộ truy vấn nằm trong 04-business-queries.sql, gồm 15 câu SELECT chỉ đọc. Chạy bằng OLONG_APP trên FREEPDB1. Có thể mở file UTF-8 trong SQL Developer và nhấn F5, hoặc chạy scripts/oracle-queries.ps1 bằng SQL*Plus. Kết quả ở chương này lấy từ log của dữ liệu mẫu ban đầu [2].')
p('Tiền đơn tính từ ORDER_ITEMS.unit_price. Chỉ đơn COMPLETED được tính doanh thu và chi tiêu hoàn tất. Tháng doanh thu dựa vào completed_at sau khi chuyển từ UTC sang Asia/Ho_Chi_Minh; không dùng giá sản phẩm hiện hành hoặc thời điểm mới đặt.')
queries=re.split(r'^PROMPT === ',read('database/oracle/04-business-queries.sql'),flags=re.M)[1:]
results=[
'Có 5 sản phẩm đang mở bán và còn tồn. Thứ tự tăng theo giá, sau đó theo id giúp kết quả ổn định khi bằng giá.',
'Có 2 sản phẩm thuộc danh mục olong-rang, trong đó OL-RANG-050 đã hết tồn. Câu này lọc danh mục và mở bán, không yêu cầu còn hàng.',
'Có 3 sản phẩm đang bán trong khoảng giá: 115.000, 120.000 và 145.000 đồng. BETWEEN bao gồm cả hai đầu khoảng.',
'Đơn OL-DEMO-001 có 2 dòng: 2 gói Olong rang, giá lịch sử 110.000 đồng/gói, thành tiền 220.000 đồng; 1 gói hoa lài 98.000 đồng. Tổng 318.000 đồng.',
'Sáu tổng tiền lần lượt cho đơn 001-006: 318.000; 280.000; 375.000; 280.000; 120.000; 125.000 đồng. Câu truy vấn giữ cả đơn hủy để đối chiếu.',
'Giá trị trung bình của 5 đơn chưa hủy là 274.600 đồng. Các đơn vượt mức này: 003 (375.000), 001 (318.000), 002 và 004 (mỗi đơn 280.000).',
'Hai khách Nguyễn An và Trần Bình có ít nhất một đơn COMPLETED. EXISTS tránh nhân bản khách khi một khách có nhiều đơn hoàn tất.',
'Hai mã OL-RANG-050 và OL-SEN-060 chưa xuất hiện trong đơn chưa hủy. Sản phẩm OL-SEN-060 có trong đơn hủy nên vẫn thỏa điều kiện.',
'Có 5 dòng danh mục. Giá trung bình các sản phẩm đang bán của danh mục Olong rang là 94.500 đồng. LEFT JOIN giữ danh mục kể cả khi không có sản phẩm thỏa điều kiện.',
'Tháng 10/2026 có 1 đơn hoàn tất, doanh thu 318.000 đồng; tháng 11/2026 có 1 đơn, doanh thu 280.000 đồng.',
'Olong rang và Olong ướp hương có ít nhất 2 sản phẩm. Truy vấn này tính cả sản phẩm ngừng bán vì không lọc is_active.',
'Ba sản phẩm: Olong rang 100 g bán 2 gói (220.000 đồng); Olong hoa lài 60 g bán 1 gói (98.000 đồng); hộp quà 200 g bán 1 hộp (280.000 đồng).',
'Hộp quà 200 g giá 280.000 và Olong đậm 80 g giá 145.000 đồng vượt giá trung bình các sản phẩm đang mở bán, khoảng 137.833,33 đồng.',
'COMPLETED có 2 đơn, tổng 598.000 đồng. CANCELLED, CONFIRMED, PENDING, SHIPPING mỗi trạng thái 1 đơn với tổng lần lượt 125.000, 280.000, 120.000, 375.000 đồng.',
'Nguyễn An chi 318.000 đồng, hạng 1; Trần Bình chi 280.000 đồng, hạng 2. Ba khách còn lại bằng 0, cùng hạng 3. DENSE_RANK không bỏ hạng sau trường hợp đồng hạng.'
]
for idx,(block,result) in enumerate(zip(queries,results),1):
    title,sql=block.split('\n',1); title=title.replace(' ===','').strip()
    if idx==15: sql=sql.replace('SET DEFINE ON','')
    sql='\n'.join(line for line in sql.splitlines() if not line.startswith('--')).strip()
    h(title,3); code(sql); p('Kết quả: '+result)
h('4.2. Minh chứng thực thi và đối chiếu')
p('Các hình dưới là trích đoạn ảnh từ log thực thi, không phải ảnh giao diện SQL Developer. Log đầy đủ và mã nguồn được đính kèm trong PDF. Các số liệu Q10 và Q14 là mốc dữ liệu mẫu; khi thêm đơn hoặc hoàn tất đơn mới, kết quả được tính lại theo dữ liệu hiện hành.')
figure(snippets['queries'],'Trích kết quả Q10-Q11 từ log SQL*Plus của dữ liệu mẫu.',maxheight=160*mm)

h('5. THỰC HÀNH QUẢN TRỊ ORACLE',1)
h('5.1. Môi trường lab và cách điều phối')
p('Các thao tác startup/shutdown và phục hồi được thực hiện trong container olong-oracle-lab, cổng 1523, volume olong-oracle-lab-data. Website tiếp tục dùng container olong-oracle ở cổng 1522. Lab có bản sao năm bảng nghiệp vụ và bảng đánh dấu SYS.OLONG_LAB_MARKER; các script quản trị kiểm tra dấu này trước khi chạy.')
p('Runner scripts/oracle-admin-lab.ps1 sao chép script vào container, điều phối SQL*Plus, thao tác file hệ điều hành, RMAN và Data Pump. Mật khẩu lab được sinh và che khỏi log. -Step All dành cho lab trống; với lab đã có dữ liệu, chọn từng bước phù hợp và kiểm tra tên đối tượng trước khi chạy.')
code('''.\\scripts\\oracle-admin-lab.ps1 -Step Instance
.\\scripts\\oracle-admin-lab.ps1 -Step Tablespace
.\\scripts\\oracle-admin-lab.ps1 -Step Security
.\\scripts\\oracle-admin-lab.ps1 -Step Recovery
.\\scripts\\oracle-admin-lab.ps1 -Step DataPump''')
h('5.2. Startup, shutdown, read only và restricted session')
p('Script 01-instance.sql minh họa vòng đời instance. Theo dõi V$INSTANCE.STATUS, V$INSTANCE.LOGINS, V$DATABASE.OPEN_MODE và V$PDBS để phân biệt trạng thái instance với chế độ mở cơ sở dữ liệu [3].')
code('''SHUTDOWN IMMEDIATE;
STARTUP NOMOUNT;
SELECT status, logins FROM v$instance;
ALTER DATABASE MOUNT;
ALTER DATABASE OPEN READ ONLY;
SELECT open_mode FROM v$database;''')
table(['Thao tác','Kết quả đã ghi nhận'],[('STARTUP NOMOUNT','Instance ở trạng thái STARTED.'),('ALTER DATABASE MOUNT','Instance MOUNTED.'),('OPEN READ ONLY','CSDL/PDB chỉ đọc; SELECT vẫn đếm được 7 sản phẩm.'),('Thử UPDATE khi chỉ đọc','Oracle từ chối với ORA-16000.'),('STARTUP RESTRICT','LOGINS = RESTRICTED.'),('DISABLE RESTRICTED SESSION','LOGINS = ALLOWED; PDB được đưa về READ WRITE.')],[5,7])
figure(snippets['instance'],'Các trạng thái instance và chế độ mở, trích từ log thực hành.',maxheight=160*mm)
p('Restricted session được kiểm tra thêm bằng một kết nối mới của OLONG_VIEWER khi PDB mở RESTRICTED. Tài khoản có CREATE SESSION nhưng không có RESTRICTED SESSION bị từ chối với ORA-01035. Sau thử nghiệm, runner mở lại PDB ở chế độ bình thường.')
h('5.3. Quản lý tablespace và di chuyển datafile')
p('Bài thực hành dùng OLONG_DEMO, tách khỏi tablespace nghiệp vụ. Tạo datafile 16 MB, resize lên 24 MB, tắt rồi bật autoextend. DBA_TABLESPACES và DBA_DATA_FILES cung cấp thông tin trạng thái, đường dẫn và AUTOEXTENSIBLE [4].')
code('''CREATE TABLESPACE OLONG_DEMO
  DATAFILE '/opt/oracle/oradata/olong_demo01.dbf'
  SIZE 16M AUTOEXTEND ON NEXT 8M MAXSIZE 128M;
ALTER DATABASE DATAFILE
  '/opt/oracle/oradata/olong_demo01.dbf' RESIZE 24M;
ALTER DATABASE DATAFILE
  '/opt/oracle/oradata/olong_demo01.dbf' AUTOEXTEND OFF;
ALTER DATABASE DATAFILE
  '/opt/oracle/oradata/olong_demo01.dbf'
  AUTOEXTEND ON NEXT 8M MAXSIZE 128M;
ALTER TABLESPACE OLONG_DEMO OFFLINE NORMAL;''')
p('Khi tablespace đã offline, runner dùng thao tác hệ điều hành để chuyển datafile sang thư mục olong-lab-moved. Sau đó ALTER DATABASE RENAME FILE cập nhật đường dẫn Oracle và đưa tablespace online. Đây là cách đã chạy được trên bản Oracle Free trong môi trường thực hành.')
code('''ALTER DATABASE RENAME FILE
  '/opt/oracle/oradata/olong_demo01.dbf'
  TO '/opt/oracle/oradata/olong-lab-moved/olong_demo01.dbf';
ALTER TABLESPACE OLONG_DEMO ONLINE;
SELECT file_name, autoextensible FROM dba_data_files
WHERE tablespace_name = 'OLONG_DEMO';
DROP TABLESPACE OLONG_DEMO
  INCLUDING CONTENTS AND DATAFILES;''')
p('Kết quả: kích thước tăng từ 16 MB lên 24 MB; AUTOEXTENSIBLE lần lượt NO và YES; datafile được nhận ở đường dẫn mới; sau DROP, số tablespace OLONG_DEMO còn lại là 0. Các lệnh này chỉ thuộc lab, không chạy vào OLONG_DATA của website.')
figure(snippets['tablespace'],'Đường dẫn mới của datafile và kết quả xóa tablespace trong lab.',maxheight=160*mm)
h('5.4. Quản trị user, quyền và role')
p('Script 03-security.sql tạo OLONG_READ_ROLE và cấp SELECT trên PRODUCTS, PRODUCT_CATEGORIES. OLONG_VIEWER nhận CREATE SESSION và role này. ACCOUNT LOCK/UNLOCK minh họa quản lý trạng thái tài khoản. Quyền Oracle và vai trò trên giao diện Laravel thuộc hai lớp quản lý khác nhau [5].')
code('''CREATE ROLE OLONG_READ_ROLE;
GRANT SELECT ON OLONG_APP.PRODUCTS TO OLONG_READ_ROLE;
GRANT SELECT ON OLONG_APP.PRODUCT_CATEGORIES
  TO OLONG_READ_ROLE;
GRANT CREATE SESSION TO OLONG_VIEWER;
GRANT OLONG_READ_ROLE TO OLONG_VIEWER;
ALTER USER OLONG_VIEWER ACCOUNT LOCK;
ALTER USER OLONG_VIEWER ACCOUNT UNLOCK;
REVOKE OLONG_READ_ROLE FROM OLONG_VIEWER;''')
table(['Phép kiểm tra','Kết quả thực tế'],[('Đăng nhập viewer, xem SESSION_ROLES','Có OLONG_READ_ROLE; SELECT đếm được 7 sản phẩm.'),('Viewer thử UPDATE','Bị chặn: ORA-41900 trên phiên bản Oracle hiện tại.'),('Kết nối mới khi PDB restricted','Bị chặn: ORA-01035.'),('Thu hồi role rồi đăng nhập lại và SELECT','Bị chặn: ORA-00942.'),('Kết thúc thực hành','Xóa user và role demo sau đối chiếu.')],[5,7])
figure(snippets['role'],'Trích thử quyền bằng phiên đăng nhập thực của OLONG_VIEWER.',maxheight=135*mm)
h('5.5. Sao lưu và phục hồi datafile bằng RMAN')
p('Bài phục hồi dùng tablespace OLONG_RECOVERY trong lab. CSDL được đưa sang ARCHIVELOG để có redo phục vụ phục hồi thay đổi sau backup. Bảng OLONG_APP.RECOVERY_PROBE chứa bản ghi số 1 trước backup và bản ghi số 2 được commit sau backup [6].')
numbered(['Tạo tablespace/datafile thực hành và bảng probe; ghi dòng số 1 rồi commit.',
'RMAN BACKUP AS BACKUPSET DATAFILE tạo bản sao lưu ở thư mục olong-lab-backup.',
'Ghi dòng số 2 sau backup, commit, archive redo hiện tại rồi offline datafile.',
'Chuyển file ra khỏi đường dẫn Oracle đăng ký, giữ bản gốc trong lab với đuôi .missing. Truy vấn probe báo không truy cập được file (ORA-00376).',
'RESTORE DATAFILE lấy lại datafile từ backupset. RECOVER DATAFILE áp dụng redo để khôi phục các thay đổi còn thiếu.',
'Đưa file online và đối chiếu cả hai dòng. Dọn bảng/tablespace thực hành; backup và file .missing còn trong volume lab.'])
code(read('database/oracle/admin/05-recovery-backup.rman').replace('EXIT;',''))
code(read('database/oracle/admin/06-recovery-restore.rman').replace('EXIT;',''))
p('Kết quả ghi nhận có thông báo media recovery complete và đọc lại được hai bản ghi. Việc xuất hiện dòng số 2 cho thấy RECOVER đã áp dụng redo sau thời điểm sao lưu. RESTORE và RECOVER có vai trò khác nhau: bản sao lưu cung cấp nền dữ liệu, redo đưa dữ liệu đến trạng thái đầy đủ cần phục hồi.')
figure(snippets['recovery'],'Trích log restore/recover và hai bản ghi được đọc lại sau phục hồi.',maxheight=170*mm)
h('5.6. Export và import một schema')
p('Data Pump thực hiện export schema OLONG_APP trong lab vào olong_schema.dmp. User thực hành OLONG_PUMP có quyền và DIRECTORY phù hợp; đích import là OLONG_COPY với tablespace OLONG_COPY_DATA. DIRECTORY trỏ tới /opt/oracle/oradata/olong-lab-pump trong container, không phải đường dẫn máy Windows [7].')
code('''expdp <ket_noi_lab> SCHEMAS=OLONG_APP
  DIRECTORY=OLONG_PUMP_DIR DUMPFILE=olong_schema.dmp
  LOGFILE=olong_export.log
impdp <ket_noi_lab> DIRECTORY=OLONG_PUMP_DIR
  DUMPFILE=olong_schema.dmp LOGFILE=olong_import.log
  REMAP_SCHEMA=OLONG_APP:OLONG_COPY
  REMAP_TABLESPACE=OLONG_DATA:OLONG_COPY_DATA
  EXCLUDE=USER''')
p('Đây là tóm tắt tham số; runner cung cấp kết nối được che mật khẩu. EXCLUDE=USER phù hợp vì user đích đã được tạo trước. Sau import, script 08-datapump-verify.sql đối chiếu số dòng, nội dung dữ liệu, CLOB, đối tượng VALID và ràng buộc ENABLED/VALIDATED.')
table(['Bảng','Nguồn','Đích','Sai khác'],[('PRODUCT_CATEGORIES','5','5','0'),('PRODUCTS','7','7','0'),('CUSTOMERS','5','5','0'),('ORDERS','6','6','0'),('ORDER_ITEMS','8','8','0')],[5,2,2,2])
p('Kết quả cuối: PASS: schema data, objects and constraints verified. Schema đích dùng đúng OLONG_COPY_DATA, tài khoản Data Pump được khóa sau demo. Dump và các log được giữ trong volume lab.')
figure(snippets['pump'],'Trích kết quả so sánh schema sau import bằng Data Pump.',maxheight=105*mm)
h('5.7. Tổng hợp minh chứng quản trị')
table(['Nội dung','Log nguồn trong docs/oracle/evidence'],[
('Instance','phase-04-01-instance.txt'),('Tablespace, chuyển file','phase-04-02-tablespace.txt; phase-04-02-datafile-move.txt; phase-04-02-tablespace-online.txt'),('User, role và restricted','phase-04-03-security.txt; phase-04-03-role-access.txt; phase-04-03-role-denied.txt; phase-04-03-restricted-denied.txt'),('RMAN','phase-04-04-rman-backup.txt; phase-04-04-datafile-missing.txt; phase-04-04-rman-restore.txt; phase-04-04-recovered.txt'),('Data Pump','phase-04-05-export.txt; phase-04-05-import.txt; phase-04-05-import-verified.txt')],[3,8])

h('6. ỨNG DỤNG WEBSITE LARAVEL KẾT NỐI ORACLE',1)
h('6.1. Kiến trúc và các thành phần')
p('Trình duyệt gửi yêu cầu đến Laravel. Controller xác thực đầu vào và gọi model/service; Eloquent qua Yajra và OCI8 thực thi SQL trên Oracle. Session file giữ giỏ hàng và báo giá. Oracle lưu dữ liệu nghiệp vụ; giao dịch quan trọng được tập trung trong app/Services/OrderService.php.')
table(['Thành phần','Vai trò'],[('Store/CatalogController','Danh sách, lọc và chi tiết sản phẩm đang mở bán.'),('ShoppingCart','Giỏ hàng trong session; cập nhật số lượng và báo giá.'),('Store/CheckoutController','Kiểm tra thông tin giao hàng và gọi dịch vụ đặt đơn.'),('OrderService','Giao dịch đặt hàng, khóa tồn và chuyển trạng thái.'),('Admin/ProductController','CRUD, tải ảnh, ngừng bán, kiểm tra tồn thay đổi.'),('Admin/OrderController','Danh sách, chi tiết và xử lý đơn sau đăng nhập.')],[5,7])
h('6.2. Các trang cửa hàng')
table(['Đường dẫn','Nội dung'],[('/','Danh sách trà, tìm kiếm và lọc danh mục.'),('/san-pham/{slug}','Chi tiết, khối lượng, giá và chọn số lượng.'),('/gio-hang','Sửa/xóa dòng và kiểm tra tổng tiền.'),('/thanh-toan','Tên, điện thoại, địa chỉ và xác nhận COD.'),('/dat-hang/{code}','Kết quả của đơn thuộc phiên mua hiện tại.')],[4,8])
figure(TMP/'new-storefront.png','Trang chủ cửa hàng với giao diện người dùng mới cập nhật ngày 11/12/2026.',maxheight=142*mm)
figure(TMP/'new-product.png','Trang chi tiết sản phẩm trong giao diện mới, hiển thị giá, tồn và nút thêm vào giỏ.',maxheight=151*mm)
figure(TMP/'new-cart.png','Trang giỏ hàng trong giao diện mới.',maxheight=145*mm)
h('6.3. Giao dịch đặt hàng và kiểm soát tồn')
p('OrderService::place đặt việc tìm/tạo khách, tạo đầu đơn, tạo các dòng hàng và giảm tồn trong DB::transaction. Sản phẩm được xử lý theo id tăng dần và khóa bằng lockForUpdate. Mỗi dòng được kiểm tra còn mở bán, số lượng hợp lệ, đủ tồn và giá khớp báo giá server trước khi ghi.')
code('''return DB::transaction(function () use ($code, $quote, $contact) {
    // Tim/tao khach va tao dau don co ma duy nhat.
    foreach (collect($quote)->sortBy('id') as $line) {
        $product = Product::whereKey($line['id'])
            ->lockForUpdate()->first();
        // Kiem tra trang thai, so luong, ton va gia.
        $order->items()->create(/* gia va ten da chot */);
        $product->decrement('stock_quantity', $line['quantity']);
    }
    return $order;
}, 3);''')
p('Đoạn mã trên rút gọn để trình bày thuật toán; mã đầy đủ đính kèm giữ toàn bộ kiểm tra và xử lý ngoại lệ. Khi một dòng thiếu tồn hoặc giá đã đổi, giao dịch rollback cả khách mới, đầu đơn, dòng đã ghi và lượng tồn đã giảm ở dòng trước.')
p('Mã đơn duy nhất giúp một lần xác nhận gửi lại chỉ tạo một đơn. UNIQUE(order_code) phân xử các yêu cầu trùng trước khi trừ tồn; dịch vụ trả lại đơn đã có. Các yêu cầu thay đổi giỏ và checkout còn dùng khóa session. Trình duyệt không được tự quyết định đơn giá.')
h('6.4. Quản trị sản phẩm và xử lý đơn')
p('Admin dùng giao diện quản trị hiện có, truy cập /admin/products và /admin/orders sau đăng nhập. Khi sửa sản phẩm, hệ thống đối chiếu giá trị tồn ban đầu để phát hiện có lượt đặt hàng xen vào thời gian chỉnh sửa. Sản phẩm đã có dòng đơn được ngừng bán khi xóa; sản phẩm chưa có tham chiếu có thể xóa thực sự.')
p('Chuyển trạng thái khóa dòng đơn trước khi kiểm tra. Hủy chỉ được phép từ PENDING hoặc CONFIRMED; hoàn tồn các sản phẩm và đổi trạng thái trong cùng giao dịch. Gửi lại trạng thái hiện tại không tăng tồn thêm. Hoàn tất ghi completed_at theo UTC và chỉ cho phép từ SHIPPING.')
figure(Path('docs/oracle/evidence/phase-05/admin-order.jpg'),'Admin xem đơn 338.000 đồng và trạng thái đã xác nhận.',maxheight=155*mm)
h('6.5. Lượt đặt hàng thực tế và đối chiếu Oracle')
p('Lượt demo trên trình duyệt tạo đơn OL-01M7WQK124YHXRT6QMZ4C6DYQE, mã nội bộ 1008, lúc 22:01:01 ngày 20/11/2026 theo giờ Việt Nam. Thông tin khách và địa chỉ là dữ liệu thử. Admin đã chuyển đơn sang CONFIRMED.')
table(['Sản phẩm','SL','Đơn giá','Thành tiền','Tồn trước/sau'],[('Olong rang 100 g','2','120.000','240.000','25 / 23'),('Olong hoa lài 60 g','1','98.000','98.000','20 / 19'),('Tổng','3','','338.000','')],[4,1,2,2,2])
figure(TMP/'new-mobile.png','Giao diện cửa hàng mới ở kích thước mobile.',maxheight=170*mm)
p('Script 05-verify-web-order.sql đọc đầu đơn, chi tiết, tổng số lượng và tồn sau mua. SQL*Plus đã đối chiếu được 1 đầu đơn, 2 dòng hàng, tổng số lượng 3 và tổng tiền 338.000 đồng. Mức tồn 23 và 19 khớp với lượt giảm tồn của hai loại trà.')
code('''SELECT o.order_code, o.status, COUNT(*) AS item_rows,
       SUM(i.quantity) AS total_quantity,
       SUM(i.quantity * i.unit_price) AS order_total
FROM orders o JOIN order_items i ON i.order_id = o.id
WHERE o.order_code = 'OL-01M7WQK124YHXRT6QMZ4C6DYQE'
GROUP BY o.order_code, o.status;''')
p('Trên máy hiện tại chưa có SQL Developer để chụp đối chiếu GUI. Minh chứng đã chạy bằng SQL*Plus trên cùng Oracle; không coi đây là ảnh SQL Developer. Khi trình bày bằng SQL Developer, kết nối OLONG_APP đến 127.0.0.1:1522/FREEPDB1, mở file 05-verify-web-order.sql và nhấn F5.')
h('6.6. Kiểm thử và giới hạn kiểm chứng')
p('Bộ kiểm thử tích hợp dùng DatabaseTransactions trên Oracle và rollback dữ liệu thử sau mỗi ca. Các ca kiểm thử quan trọng gồm:')
table(['Nhóm kiểm thử','Điều kiện được xác nhận'],[('Đặt hàng','Rollback toàn đơn khi dòng sau thiếu tồn; từ chối giá thay đổi; gửi trùng không tạo thêm đơn.'),('Lịch sử và tồn','Giữ giá lúc đặt; hủy hoàn tồn một lần; sản phẩm có đơn được lưu lịch sử.'),('Trạng thái và thời gian','Chuyển trạng thái hợp lệ; completed_at UTC và hiển thị giờ Việt Nam.'),('Giao diện và phân quyền','Catalog đúng trạng thái mở bán; bảo vệ admin; biên nhận theo phiên mua.'),('Quản trị sản phẩm','CRUD sản phẩm chưa có đơn, tải ảnh và phát hiện tồn thay đổi khi đang sửa.')],[4,8])
p('Lần kiểm thử lưu ở giai đoạn 5 đạt 13 tests, 58 assertions. Chương 7 bổ sung kết quả diễn tập khi tổng hợp báo cáo. Các ca này kiểm tra logic giao dịch và tình huống thay đổi dữ liệu; chưa phải bài đo tải nhiều người dùng hoặc phép chứng minh mọi lịch chạy đồng thời.')
p('Giao diện đã được xem ở desktop 1366 px và mobile 390 px. Ảnh sản phẩm minh họa dùng chung khi chưa có ảnh riêng; quản trị viên có thể tải JPG, PNG hoặc WebP tối đa 4 MB. Bản demo chưa tích hợp thanh toán trực tuyến, vận chuyển thực tế hoặc hạ tầng triển khai công khai.')

h('7. DIỄN TẬP VÀ HƯỚNG DẪN TRÌNH BÀY',1)
h('7.1. Chuẩn bị trên máy mang báo cáo')
numbered(['Khởi động Docker Desktop, đợi engine sẵn sàng. Kiểm tra hai container olong-oracle và olong-oracle-lab, phân biệt cổng 1522 và 1523.',
'Khởi động website bằng scripts/php-oracle.ps1 với artisan serve trên cổng 8092. Mở http://127.0.0.1:8092/ và kiểm tra danh sách trà đọc từ Oracle.',
'Chuẩn bị tài khoản admin local và thông tin kết nối OLONG_APP; lấy mật khẩu từ cấu hình máy. Không đưa mật khẩu vào slide hoặc log trình chiếu.',
'Mở sẵn ERD, script truy vấn, script kiểm tra đơn web, thư mục log và ảnh quản trị. Nếu dùng SQL Developer, chuẩn bị kết nối đúng service name FREEPDB1.',
'Chạy bộ kiểm thử bằng wrapper PHP trước buổi báo cáo. Giữ dữ liệu mẫu và đơn demo; các bài quản trị thay đổi trạng thái hoặc file chỉ chạy trong lab.'])
h('7.2. Kết quả kiểm tra khi tổng hợp báo cáo')
status=TMP/'rehearsal-summary.json'
checks=json.loads(status.read_text(encoding='utf-8-sig')) if status.exists() else {}
table(['Hạng mục','Kết quả'],[
('Oracle website và lab',checks.get('docker','Hai container đã khởi động và báo healthy ngày 21/11/2026.')),
('Bộ kiểm thử',checks.get('tests','Đã có log 13 tests, 58 assertions của lần chạy giai đoạn 5; cần kiểm tra lại trước khi trình bày.')),
('Trang cửa hàng',checks.get('http','Mở trên trình duyệt sau khi khởi động Laravel bằng wrapper OCI8.')),
('Đơn demo Oracle',checks.get('order','Minh chứng SQL*Plus: 1 đơn, 2 dòng, 3 sản phẩm, 338.000 đồng; trạng thái CONFIRMED.'))
],[4,8])
h('7.3. Kịch bản trình bày đề xuất')
table(['Thời lượng dự kiến','Nội dung và thao tác'],[('2 phút','Giới thiệu phạm vi, năm bảng, ERD, giá lịch sử và trạng thái đơn.'),('3 phút','Cho thấy OLONG_APP/OLONG_DATA, số dòng mẫu, khóa và ràng buộc. Chạy đại diện truy vấn cơ bản, lồng và doanh thu tháng.'),('6-8 phút','Minh họa quản trị trong lab: instance, tablespace, quyền, RMAN và Data Pump. Mở log đầy đủ nếu thao tác cần chờ.'),('3 phút','Đặt hàng trên web, admin xác nhận và truy vấn Oracle đối chiếu đầu đơn, chi tiết và tồn.'),('1 phút','Giải thích rollback, chống gửi trùng và giới hạn của bản demo.')],[3,9])
p('Thời lượng trên là phương án diễn tập, không phải thời gian do đề bắt buộc. Nhóm điều chỉnh theo thời lượng giảng viên giao. Với lab đã chạy Data Pump, không chạy lại All nguyên trạng vì user/schema đích và dump đã tồn tại; kiểm tra trạng thái rồi chọn bước phù hợp.')
h('7.4. Các tình huống cần giải thích khi vấn đáp')
table(['Câu hỏi','Giải thích'],[('Tại sao có ORDER_ITEMS?','Đơn có nhiều sản phẩm, sản phẩm thuộc nhiều đơn; bảng trung gian lưu thêm số lượng và giá tại lúc bán.'),('Tại sao không lấy PRODUCTS.price để tính đơn cũ?','Giá hiện hành có thể đổi; unit_price đã chốt giữ tổng đơn ổn định.'),('Làm sao tránh bán quá tồn?','Khóa dòng sản phẩm, kiểm tra lại tồn và giảm tồn trong cùng transaction.'),('RESTORE khác RECOVER thế nào?','RESTORE lấy file từ backup; RECOVER áp dụng redo, thể hiện bằng dòng ghi sau backup vẫn còn.'),('User mới có đủ quyền quản trị không?','OLONG_APP phục vụ nghiệp vụ; bài quản trị dùng tài khoản có quyền trong lab riêng.'),('Vì sao SQL báo ít đơn hơn hiện tại?','Log chương 4 chụp mốc dữ liệu mẫu; lượt đặt web phát sinh sau đó, được đối chiếu riêng.')],[5,8])

h('8. KẾT LUẬN VÀ HƯỚNG PHÁT TRIỂN',1)
p('Đề tài đã xây dựng mô hình gồm năm bảng nghiệp vụ, hiện thực trên user và tablespace Oracle mới, có dữ liệu mẫu và bộ script kiểm tra. Mười lăm truy vấn khai thác dữ liệu bao phủ truy vấn cơ bản, kết nối, truy vấn lồng, gom nhóm, thống kê và xếp hạng. Các bài quản trị đã có log thực thi từ môi trường lab riêng.')
p('Website Laravel cung cấp luồng mua trà và xử lý đơn, ghi nhận giao dịch thực tế trên Oracle. Các cơ chế khóa dòng, rollback, mã đơn duy nhất và lưu giá lịch sử giúp bảo vệ tính nhất quán khi đặt, hủy hoặc chỉnh sửa dữ liệu. Lượt demo 338.000 đồng được đối chiếu trực tiếp bằng SQL*Plus.')
p('Các hướng phát triển tiếp theo gồm theo dõi thanh toán, tính phí vận chuyển, lịch sử thay đổi trạng thái, nhiều quy cách đóng gói, xác minh khách, kiểm thử tải và quy trình backup định kỳ. Những nội dung này nằm ngoài phạm vi bản demo hiện tại. Trước khi nộp, nhóm bổ sung thông tin bìa và kiểm tra yêu cầu nộp bản Word của giảng viên, vì bản giao trong bước này là PDF theo yêu cầu của nhóm.')

h('TÀI LIỆU THAM KHẢO',1)
refs=[
'[1] Trường Đại học Giao thông vận tải, Khoa Công nghệ thông tin. Đề thi học phần Công nghệ Oracle, năm học 2025-2026. Tệp De Thi Oracle UTC 2026.pdf, trang 1-3; đề số 24 và yêu cầu chung tại trang 2-3.',
'[2] Dự án olong-tea-ecommerce. Mã nguồn Laravel, docs/oracle, database/oracle và scripts; log thực hành ngày 20/11/2026, kiểm tra tổng hợp ngày 21/11/2026.',
'[3] Oracle. SQL*Plus User’s Guide and Reference: STARTUP. https://docs.oracle.com/en/database/oracle/oracle-database/26/sqpug/STARTUP.html',
'[4] Oracle. Administrator’s Guide: Managing Data Files and Temp Files. https://docs.oracle.com/en/database/oracle/oracle-database/26/admin/managing-data-files-and-temp-files.html',
'[5] Oracle. Database Security Guide: Configuring Privilege and Role Authorization. https://docs.oracle.com/en/database/oracle/oracle-database/26/dbseg/configuring-privilege-and-role-authorization.html',
'[6] Oracle. Backup and Recovery User’s Guide: Performing Complete Database Recovery. https://docs.oracle.com/en/database/oracle/oracle-database/26/bradv/rman-complete-database-recovery.html',
'[7] Oracle. Data Pump Import Parameters. https://docs.oracle.com/en/database/oracle/oracle-database/26/sutil/parameters-available-command-line-mode-import-oracle-data-pump.html',
'[8] Yajra. Laravel-OCI8. https://github.com/yajra/laravel-oci8',
'[9] PHP. OCI8 Manual. https://www.php.net/manual/en/book.oci8.php'
]
for ref in refs: p(ref)

h('PHỤ LỤC A. DDL NĂM BẢNG NGHIỆP VỤ',1)
p('Mã DDL dưới đây trích từ 01-create-schema.sql. Chạy sau khi tạo user và tablespace; kết nối bằng OLONG_APP. Các dòng dài có thể được xuống dòng trong bản in. Tệp đính kèm PDF giữ nguyên mã nguồn.')
ddl=read('database/oracle/01-create-schema.sql')
for match in re.finditer(r'CREATE TABLE (\w+) \(.*?(?=\nCREATE TABLE |\nCREATE INDEX |\Z)',ddl,re.S):
    h(match.group(1).upper(),3); code(match.group(0))
code('\n'.join(line for line in ddl.splitlines() if line.startswith('CREATE INDEX')))

h('PHỤ LỤC B. DANH MỤC TỆP VÀ MINH CHỨNG',1)
p('PDF có nhúng các tệp SQL, RMAN, PowerShell, dịch vụ đặt hàng, kiểm thử và log nguồn để nhóm đối chiếu. Trong trình đọc PDF hỗ trợ attachments, mở bảng Attachments để lấy tệp. Tên tệp đính kèm giữ đường dẫn tương đối của dự án; không kèm .env hoặc mật khẩu.')
table(['Nhóm tệp','Công dụng'],[('database/oracle/00-03','Tạo owner/tablespace, DDL, seed và xác minh.'),('database/oracle/04-05','15 truy vấn nghiệp vụ và kiểm tra đơn web.'),('database/oracle/admin','Instance, tablespace, security, RMAN và Data Pump.'),('scripts/*.ps1','Wrapper OCI8, runner truy vấn và runner lab.'),('docs/oracle/evidence/*.txt','Kết quả SQL và quản trị có thời điểm ghi nhận.'),('docs/oracle/evidence/phase-05','Kết quả đối chiếu đơn và kiểm thử giai đoạn 5.'),('app/Services/OrderService.php','Mã đầy đủ giao dịch đặt, chuyển trạng thái và hoàn tồn.'),('tests/Feature/TeaCheckoutTest.php','Các ca kiểm thử tích hợp nghiệp vụ.')],[5,8])
p('Ảnh gốc ERD và web được lưu trong docs/oracle; ảnh quản trị ở docs/oracle/evidence/images. File sources.txt đi kèm liệt kê log nguồn và mã SHA256 của ảnh dựng từ log, giúp truy lại nguồn dữ liệu minh chứng.')

raw=TMP/'report-layout.pdf'; Report(raw).multiBuild(story)
writer=PdfWriter(); writer.clone_document_from_reader(PdfReader(raw))
attachments=[]
for pat in ['database/oracle/*.sql','database/oracle/admin/*.sql','database/oracle/admin/*.rman','scripts/php-oracle.ps1','scripts/oracle-queries.ps1','scripts/oracle-admin-lab.ps1','docs/oracle/evidence/*.txt','docs/oracle/evidence/phase-05/*.txt','docs/oracle/evidence/images/sources.txt','app/Services/OrderService.php','tests/Feature/TeaCheckoutTest.php']:
    for path in sorted(ROOT.glob(pat)):
        rel=path.relative_to(ROOT).as_posix()
        if rel not in attachments:
            writer.add_attachment(rel,path.read_bytes()); attachments.append(rel)
for path in [TMP/'rehearsal-tests.txt',TMP/'rehearsal-summary.json',TMP/'rehearsal-oracle.txt']:
    if path.exists(): writer.add_attachment('rehearsal/'+path.name,path.read_bytes())
final=OUT/'Bao_cao_Oracle_Tra_Olong_De_24.pdf'
with final.open('wb') as f: writer.write(f)
print(json.dumps({'pdf':str(final),'pages':len(writer.pages),'attachments':len(attachments),'figures':figures},ensure_ascii=False))
