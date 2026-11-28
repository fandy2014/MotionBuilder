"""Fail closed before running a media child. libseccomp rejects alternate ABIs."""
import ctypes as c
import errno
import os
import sys

lib = c.CDLL('libseccomp.so.2')
u32 = c.c_uint32
class Comparison(c.Structure):
    _fields_ = [('arg', c.c_uint), ('op', c.c_uint), ('mask', c.c_uint64), ('value', c.c_uint64)]

def bind(name, result, *args):
    f = getattr(lib, name)
    f.restype, f.argtypes = result, args
    return f

init = bind('seccomp_init', c.c_void_p, u32)
resolve = bind('seccomp_syscall_resolve_name', c.c_int, c.c_char_p)
rule = bind('seccomp_rule_add_array', c.c_int, c.c_void_p, u32, c.c_int, c.c_uint, c.POINTER(Comparison))
load = bind('seccomp_load', c.c_int, c.c_void_p)
if os.uname().machine != 'x86_64':
    sys.exit('Unreviewed clone ABI')
ctx = init(0x7fff0000)  # SCMP_ACT_ALLOW
if not ctx:
    sys.exit('Cannot initialize sandbox filter')
for name, err, mask in [('unshare', errno.EPERM, 0), ('setns', errno.EPERM, 0), ('clone3', errno.ENOSYS, 0), ('clone', errno.EPERM, 0x10000000)]:
    nr = resolve(name.encode())
    cmp = Comparison(0, 7, mask, mask)  # SCMP_CMP_MASKED_EQ, CLONE_NEWUSER
    if nr < 0 or rule(ctx, 0x50000 | err, nr, int(bool(mask)), c.byref(cmp) if mask else None) != 0:
        sys.exit('Cannot configure sandbox filter')
if load(ctx) != 0:
    sys.exit('Cannot install sandbox filter')
os.execvp(sys.argv[1], sys.argv[1:])
