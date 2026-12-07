import subprocess, json, os, sys, array
src, outdir = sys.argv[1], sys.argv[2]
SR = 22050
def ff(*a): subprocess.run(['ffmpeg','-v','error','-y',*a], check=True)
def wav(inp, out, flt):
    ff('-i', inp, '-af', f'{flt},aresample={SR},aformat=sample_fmts=s16:channel_layouts=mono', out)
seg = []
tel = "highpass=f=320,lowpass=f=3300,acompressor=threshold=-20dB:ratio=6:attack=5:release=60,volume=1.5,acrusher=bits=12:mix=0.2"
room = "highpass=f=80,acompressor=threshold=-22dB:ratio=3"
plan = [('00-vyzvaneni','ring','atrim=0:5.2,afade=t=out:st=4.7:d=0.5,volume=0.6')]
for f in sorted(os.listdir(src)):
    if f[:2].isdigit() and f[:2] not in ('00','08'):
        who = 'volajici' if 'volajici' in f else 'marie'
        plan.append((f[:-4], who, tel if who=='volajici' else room))
plan.append(('08-obsazeno','busy','atrim=0:3,afade=t=out:st=2.6:d=0.4,volume=0.6'))
parts=[]; t=0.0; samples=array.array('h')
gap = array.array('h', [0]*int(SR*0.35))
for name, who, flt in plan:
    w = f'/tmp/tel/{name}.wav'; wav(f'{src}/{name}.mp3', w, flt)
    data = open(w,'rb').read()[44:]; a = array.array('h'); a.frombytes(data)
    dur = len(a)/SR
    seg.append({'od': round(t,2), 'do': round(t+dur,2), 'kdo': who})
    samples.extend(a); t += dur
    if who not in ('busy',): samples.extend(gap); t += len(gap)/SR
# vrcholy pro křivku: 600 sloupců
N=600; step=max(1,len(samples)//N); peaks=[]
for i in range(N):
    ch=samples[i*step:(i+1)*step]
    peaks.append(round(max((abs(x) for x in ch), default=0)/32768,3))
mx=max(peaks) or 1; peaks=[round(p/mx,3) for p in peaks]
raw='/tmp/tel/all.raw'; open(raw,'wb').write(samples.tobytes())
os.makedirs(outdir, exist_ok=True)
ff('-f','s16le','-ar',str(SR),'-ac','1','-i',raw,'-af','loudnorm=I=-17:TP=-1.5','-b:a','64k',f'{outdir}/telefonat.mp3')
json.dump({'delka': round(t,2), 'useky': seg, 'krivka': peaks}, open(f'{outdir}/telefonat.json','w'), ensure_ascii=False)
print(round(t,1), 's,', len(seg), 'úseků')
