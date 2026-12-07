from PIL import Image
import numpy as np, json, sys
SRC='/home/claude/seniori/obrazky/ukazky/'
SX0,SX1,SY0,SY1=229,846,59,1311   # zelený displej v ruka.png
ratio=(SY1-SY0)/(SX1-SX0)
out={}
for n,kind in [('sms-balik.png','chat'),('bazar-chat.png','chat'),('ahoj-mami.png','chat'),('zazracna-rada.jpg','feed'),('investice-reklama.jpg','feed')]:
    im=Image.open(SRC+n).convert('RGB'); w,h=im.size; a=np.asarray(im).astype(int)
    Hn=int(round(w*ratio)); ins=Hn-h
    if kind=='chat':
        white=(np.abs(a-255).max(axis=2)<6).all(axis=1)
        y=h-1
        while y>0 and white[y]: y-=1          # spodní okraj lišty
        while y>0 and not white[y]: y-=1      # horní okraj lišty
        top=y; g=y
        while g>0 and white[g]: g-=1          # konec zpráv
        cut=(g+top)//2
        bg=(255,255,255)
    else:
        cut=h; bg=tuple(int(v) for v in a[h-3,5])
    new=Image.new('RGB',(w,Hn),bg); new.paste(im.crop((0,0,w,cut)),(0,0)); new.paste(im.crop((0,cut,w,h)),(0,cut+ins))
    nm=n.rsplit('.',1)[0]+'-tel.'+('png' if n.endswith('png') else 'jpg')
    new.save(SRC+nm,optimize=True,quality=88)
    out[n]=dict(h=h,Hn=Hn,cut=cut,ins=ins,nm=nm)
    print(n,out[n])
json.dump(out,open('/tmp/tel.json','w'))
