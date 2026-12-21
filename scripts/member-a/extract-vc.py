"""Extract CAB payloads from an already signature-verified Microsoft VC installer.

This does not install anything or write system DLLs. The caller must verify
Authenticode before invoking, and verify extracted DLL signatures before use.
"""
import argparse, struct, subprocess
from pathlib import Path
parser=argparse.ArgumentParser();parser.add_argument('--installer',required=True);parser.add_argument('--sevenzip',required=True);parser.add_argument('--output',required=True)
args=parser.parse_args();data=Path(args.installer).read_bytes();dest=Path(args.output).resolve();dest.mkdir(parents=True,exist_ok=True)
offset=0;index=0
while True:
    offset=data.find(b'MSCF\0\0\0\0',offset)
    if offset<0:break
    length=struct.unpack_from('<I',data,offset+8)[0]
    if length>36 and offset+length<=len(data):
        archive=dest/f'container-{index}.cab';archive.write_bytes(data[offset:offset+length])
        subprocess.run([args.sevenzip,'x',str(archive),'-o'+str(dest/f'container-{index}'),'-y'],check=True,stdout=subprocess.DEVNULL)
        index+=1
    offset+=8
print(f'Extracted {index} signed-installer CAB containers into workspace.')
