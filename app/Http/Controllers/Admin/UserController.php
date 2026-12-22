<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
class UserController extends Controller
{
    public function index(): View { $users=User::latest()->paginate(20); return view('admin.users.index',compact('users')); }
    public function create(): View { $user=new User(); return view('admin.users.form',compact('user')); }
    public function store(Request $request): RedirectResponse
    {
        $data=$request->validate(['name'=>['required','string','max:120'],'email'=>['required','email','max:160','unique:users,email'],'phone'=>['nullable','string','max:30'],'role'=>['required',Rule::in(array_keys(User::ROLES))],'customer_tier'=>['nullable',Rule::in(array_keys(User::CUSTOMER_TIERS))],'password'=>['required','string','min:10']]);
        $data['customer_tier'] = $data['customer_tier'] ?? 'reguler';
        $data['password']=Hash::make($data['password']); User::create($data);
        return redirect()->route('admin.users.index')->with('success','Akun staf berhasil dibuat.');
    }
    public function edit(User $user): View { return view('admin.users.form',compact('user')); }
    public function update(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->id===$user->id && $request->input('role')!=='owner',422,'Owner tidak dapat menurunkan role akunnya sendiri.');
        $data=$request->validate(['name'=>['required','string','max:120'],'email'=>['required','email','max:160',Rule::unique('users','email')->ignore($user->id)],'phone'=>['nullable','string','max:30'],'role'=>['required',Rule::in(array_keys(User::ROLES))],'customer_tier'=>['nullable',Rule::in(array_keys(User::CUSTOMER_TIERS))],'password'=>['nullable','string','min:10']]);
        $data['customer_tier'] = $data['customer_tier'] ?? ($user->customer_tier ?? 'reguler');
        if(empty($data['password'])) unset($data['password']); else $data['password']=Hash::make($data['password']);
        $user->fill($data)->save();
        // Keep the legacy flag aligned for compatibility with older code.
        $user->forceFill(['is_admin'=>$user->role==='owner'])->save();
        return redirect()->route('admin.users.index')->with('success','Akun dan role berhasil diperbarui.');
    }
    public function destroy(Request $request, User $user): RedirectResponse
    {
        abort_if($request->user()->id===$user->id,422,'Anda tidak dapat menghapus akun sendiri.');
        abort_if($user->orders()->exists(),422,'Akun memiliki riwayat pesanan dan tidak dapat dihapus.');
        $user->delete(); return back()->with('success','Akun berhasil dihapus.');
    }
}
