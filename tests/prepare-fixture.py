import hashlib,json,pathlib,subprocess,sys,shutil
root=pathlib.Path(__file__).resolve().parents[1]
out=pathlib.Path(sys.argv[1]);out.mkdir(parents=True,exist_ok=True)
wc=out/'wc';payload=out/'payload';(wc/'.svn').mkdir(parents=True);(wc/'tags').mkdir();(wc/'assets').mkdir()
(wc/'.svn/probe').write_text('preserve working copy')
base='5200b92cba55f56ff4a378e4389cab89156aba1b'
paths=[p for p in subprocess.check_output(['git','ls-tree','-r','--name-only',base],cwd=root,text=True).splitlines() if p != 'README.md']
reviewed=json.loads((root/'runtime-src/SVN_BASELINE.json').read_text())['sha256']
baseline={}
for p in paths:
 data=(root/'runtime-src/svn-15.0.0-readme.txt').read_bytes() if p=='readme.txt' else subprocess.check_output(['git','show',base+':'+p],cwd=root)
 text=data.decode().replace('\r\n','\n').rstrip()+'\n'
 baseline[p]=hashlib.sha256(text.encode()).hexdigest()
 assert baseline[p]==reviewed[p],p
 target=wc/'trunk'/p;target.parent.mkdir(parents=True,exist_ok=True);target.write_bytes(data)
for p in paths+['assets/css/weshareai-runtime.css','runtime-src/RUNTIME_PROVENANCE.json']:
 target=payload/'trunk'/p;target.parent.mkdir(parents=True,exist_ok=True);shutil.copyfile(root/p,target)
for n in range(1,11):(wc/'assets'/f'screenshot-{n}.png').write_bytes(b'preserve-old-image-'+str(n).encode())
(wc/'assets/screenshot-11.png').write_bytes(b'obsolete-image')
(payload/'assets').mkdir()
for n in range(11,17):shutil.copyfile(root/'wordpress-org-assets'/f'screenshot-{n}.png',payload/'assets'/f'screenshot-{n}.png')
(payload/'baseline.json').write_text(json.dumps(baseline))
for folder,name in [('trunk','manifest.json'),('assets','assets-manifest.json')]:
 values={str(p.relative_to(payload/folder)).replace('\\','/'):hashlib.sha256(p.read_bytes()).hexdigest() for p in (payload/folder).rglob('*') if p.is_file()}
 (payload/name).write_text(json.dumps(values))
# Simulate a leftover Git-only file in an already-extracted package. It must not be copied.
(payload/'trunk/README.md').write_text('Git-only extraction leftover')
shutil.copyfile(root/'tools/prepare-svn.cmd',payload/'PREPARE-SVN.cmd')
