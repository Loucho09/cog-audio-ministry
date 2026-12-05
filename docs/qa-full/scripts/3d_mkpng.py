import zlib, struct, os
w = h = 1400
raw = b''.join(b'\x00' + os.urandom(w * 3) for _ in range(h))
def ch(t, d):
    c = struct.pack('>I', len(d)) + t + d
    return c + struct.pack('>I', zlib.crc32(t + d) & 0xffffffff)
png = b'\x89PNG\r\n\x1a\n' + ch(b'IHDR', struct.pack('>IIBBBBB', w, h, 8, 2, 0, 0, 0)) + ch(b'IDAT', zlib.compress(raw, 0)) + ch(b'IEND', b'')
open('docs/qa-full/big.png', 'wb').write(png)
print(len(png) / 1e6)
