<?php defined('BASEPATH') OR exit('No direct script access allowed');
class App extends CI_Controller {
    private $user;
    private $interval = 15;
    public function __construct() {
        parent::__construct(); $this->load->model('Hadir_model','m');
        $this->user = $this->session->userdata('user');
        date_default_timezone_set('Asia/Jakarta');
        if ($this->user) {
            $account = $this->m->find('users', $this->user['id']);
            if (!$account) { $this->session->sess_destroy(); redirect('app/login'); }
            $this->user = ['id'=>$account->id, 'name'=>$account->name, 'role'=>$account->role];
            $this->session->set_userdata('user', $this->user);
            $this->db->query('INSERT INTO user_activity (user_id,last_seen) VALUES (?,?) ON DUPLICATE KEY UPDATE last_seen=VALUES(last_seen)', [(int)$account->id,date('Y-m-d H:i:s')]);
        }
    }
    private function out($view,$data=[]) { $data['user']=$this->user; $data['current']=$view; $this->load->view('hadir/layout',array_merge($data,['view'=>$view])); }
    private function auth($role=null) { if (!$this->user) redirect('app/login'); if ($role && $this->user['role'] !== $role && !($role==='guru' && $this->user['role']==='admin')) show_error('Halaman ini tidak tersedia untuk akun Anda.',403); }
    private function post() { if ($this->input->method() !== 'post') show_404(); }
    private function val($name) { return trim((string)$this->input->post($name)); }
    private function flash($message,$type='success') { $this->session->set_flashdata('notice',['type'=>$type,'text'=>$message]); }
    private function go($url) { redirect('app/'.$url); }
    private function ejson($data) { $this->output->set_content_type('application/json')->set_output(json_encode($data)); }
    public function login() {
        if ($this->user) $this->go('index');
        if ($this->input->method()==='post') {
            $name=$this->val('username'); $password=(string)$this->input->post('password');
            $role=$this->val('login_role'); $u=$this->db->get_where('users',['username'=>$name])->row();
            if ($u && in_array($role,['admin','guru','siswa'],true) && $u->role===$role && password_verify($password,$u->password_hash)) { $this->session->sess_regenerate(TRUE); $this->session->set_userdata('user',['id'=>$u->id,'name'=>$u->name,'role'=>$u->role]); $this->go('index'); }
            $this->flash('Nama pengguna atau kata sandi salah.','danger'); redirect('app/login');
        }
        $this->load->view('hadir/login');
    }
    public function logout() { $this->post(); $this->session->sess_destroy(); redirect('app/login'); }
    public function index() {
        $this->auth(); $data=[];
        if($this->user['role']!=='siswa') {
            $data['stats']=['kelas'=>$this->db->count_all('classes'),'siswa'=>$this->db->count_all('students'),'sesi'=>$this->db->where('is_open',1)->count_all_results('sessions'),'hadir'=>$this->db->where('status','Hadir')->count_all_results('attendance')];
            $data['sessions']=$this->m->sessions();
        } else { $data['student']=$this->m->student_for_user($this->user['id']); $data['records']=$data['student'] ? $this->db->select('attendance.*,sessions.title,sessions.meeting_date')->from('attendance')->join('sessions','sessions.id=attendance.session_id')->where('student_id',$data['student']->id)->order_by('attendance.id','DESC')->limit(5)->get()->result() : []; }
        $this->out('home',$data);
    }
    public function classes($action='list',$id=0) {
        $this->auth('guru'); $id=(int)$id; $item=$id?$this->m->find('classes',$id):null;
        if ($id && !$item) show_404();
        if ($action==='delete') { $this->post(); if ($this->db->where('class_id',$id)->count_all_results('students') || $this->db->where('class_id',$id)->count_all_results('sessions') || $this->db->where('class_id',$id)->count_all_results('class_teaching')) $this->flash('Kelas tidak dapat dihapus karena masih memiliki siswa, sesi, atau pembagian mengajar.','danger'); else { $this->m->remove('classes',$id); $this->flash('Kelas berhasil dihapus.'); } $this->go('classes'); }
        if ($action==='save') { $this->post(); $name=$this->val('name'); $info=$this->val('info'); if($name==='' || mb_strlen($name)>100 || mb_strlen($info)>200) { $this->flash('Nama kelas wajib diisi (maksimal 100 karakter).','danger'); $this->go('classes/'.($id?'edit/'.$id:'add')); } $this->m->save('classes',['name'=>$name,'info'=>$info],$id); $this->flash($id?'Kelas berhasil diubah.':'Kelas berhasil ditambahkan.'); $this->go('classes'); }
        if ($action==='add'||$action==='edit') { $this->out('class_form',['item'=>$item]); return; }
        if($action!=='list') show_404(); $this->out('classes',['items'=>$this->m->all('classes')]);
    }
    public function students($action='list',$id=0) {
        $this->auth('guru'); $id=(int)$id; $item=$id?$this->m->find('students',$id):null; if($id&&!$item) show_404();
        if($action==='delete') { $this->post(); if($this->db->where('student_id',$id)->count_all_results('attendance')) $this->flash('Siswa memiliki riwayat presensi dan tidak dapat dihapus.','danger'); else { $profile=$this->m->student_detail($id); $this->m->remove('students',$id); $this->m->remove('users',$item->user_id); if($profile && $profile->avatar_filename && preg_match('/^[a-f0-9]{32}\.jpg$/',$profile->avatar_filename)) @unlink(APPPATH.'private_media/avatars/'.$profile->avatar_filename); $this->flash('Siswa berhasil dihapus.'); } $this->go('students'); }
        if($action==='save') {
            $this->post(); $name=$this->val('name'); $nis=$this->val('nis'); $class=(int)$this->val('class_id'); $username=$this->val('username'); $password=$this->val('password');
            $bad=$name===''||mb_strlen($name)>100||!preg_match('/^[A-Za-z0-9_.-]{3,40}$/',$username)||$nis===''||mb_strlen($nis)>30||!$this->m->find('classes',$class)||(!$id&&strlen($password)<6)||($password!==''&&strlen($password)<6);
            if ($item && (int)$item->class_id !== $class && $this->db->where('student_id',$id)->count_all_results('attendance')) { $this->flash('Kelas siswa tidak dapat diubah karena sudah memiliki riwayat presensi.','danger'); $this->go('students/edit/'.$id); }
            $duplicate=$this->db->where('username',$username)->where('id !=',$item?$item->user_id:0)->count_all_results('users') || $this->db->where('nis',$nis)->where('id !=',$id)->count_all_results('students');
            if($bad||$duplicate) { $this->flash('Periksa isian: nama, NIS unik, kelas, username unik (3–40 huruf/angka), dan password minimal 6 karakter.','danger'); $this->go('students/'.($id?'edit/'.$id:'add')); }
            $this->db->trans_start(); $u=['name'=>$name,'username'=>$username,'role'=>'siswa']; if($password!=='') $u['password_hash']=password_hash($password,PASSWORD_DEFAULT);
            if($id) { $uid=$item->user_id; $this->m->save('users',$u,$uid); } else { $this->m->save('users',$u); $uid=$this->db->insert_id(); }
            $this->m->save('students',['name'=>$name,'nis'=>$nis,'class_id'=>$class,'user_id'=>$uid],$id); $this->db->trans_complete();
            $this->flash($this->db->trans_status()?'Data siswa berhasil disimpan.':'Data gagal disimpan.',$this->db->trans_status()?'success':'danger'); $this->go('students');
        }
        if($action==='add'||$action==='edit') { $account=$item?$this->m->find('users',$item->user_id):null; $this->out('student_form',['item'=>$item,'account'=>$account,'classes'=>$this->m->classes()]); return; }
        if($action!=='list') show_404(); $this->out('students',['items'=>$this->m->students()]);
    }
    public function sessions($action='list',$id=0) {
        $this->auth('guru'); $id=(int)$id; $item=$id?$this->m->find('sessions',$id):null; if($id&&!$item) show_404();
        if($action==='delete') { $this->post(); if($this->db->where('session_id',$id)->count_all_results('attendance')) $this->flash('Sesi memiliki riwayat dan tidak dapat dihapus.','danger'); else { $this->m->remove('sessions',$id); $this->flash('Sesi berhasil dihapus.'); } $this->go('sessions'); }
        if($action==='start_qr') { $this->post(); if (!$item) show_404(); $this->m->save('sessions',['is_open'=>1,'secret'=>bin2hex(random_bytes(32))],$id); $this->go('sessions/qr/'.$id); }
        if($action==='toggle') { $this->post(); $this->m->save('sessions',['is_open'=>$item->is_open?0:1,'secret'=>bin2hex(random_bytes(32))],$id); $this->flash($item->is_open?'Sesi ditutup.':'Sesi dibuka.'); $this->go('sessions'); }
        if($action==='save') { $this->post(); $title=$this->val('title'); $class=(int)$this->val('class_id'); $date=$this->val('meeting_date'); $d=DateTime::createFromFormat('!Y-m-d',$date); if($title===''||mb_strlen($title)>120||!$this->m->find('classes',$class)||!$d||$d->format('Y-m-d')!==$date) { $this->flash('Judul, kelas, dan tanggal yang valid wajib diisi.','danger'); $this->go('sessions/'.($id?'edit/'.$id:'add')); }
            if($item && (int)$item->class_id!==$class && $this->db->where('session_id',$id)->count_all_results('attendance')) { $this->flash('Kelas tidak dapat diubah karena sesi sudah memiliki presensi.','danger'); $this->go('sessions/edit/'.$id); }
            $subject=$this->val('subject'); $teacher=(int)$this->val('teacher_user_id'); if(mb_strlen($subject)>100 || ($teacher && !$this->db->get_where('users',['id'=>$teacher,'role'=>'guru'])->row())) { $this->flash('Periksa mata pelajaran dan guru.','danger'); $this->go('sessions/'.($id?'edit/'.$id:'add')); } $row=['title'=>$title,'class_id'=>$class,'meeting_date'=>$date,'subject'=>$subject,'teacher_user_id'=>$teacher ?: null]; if(!$id) { $row['is_open']=0; $row['secret']=bin2hex(random_bytes(32)); } $this->m->save('sessions',$row,$id); $this->flash('Sesi berhasil disimpan.'); $this->go('sessions'); }
        if($action==='add'||$action==='edit') { $this->out('session_form',['item'=>$item,'classes'=>$this->m->classes(),'teachers'=>$this->db->where('role','guru')->order_by('name')->get('users')->result(),'subjects'=>$this->db->distinct()->select('subject')->order_by('subject')->get('class_teaching')->result()]); return; }
        if($action==='qr') { if(!$item->is_open) { $this->flash('Buka sesi terlebih dahulu.','danger'); $this->go('sessions'); } $this->out('qr',['item'=>$item]); return; }
        if($action==='token') { if(!$item->is_open) { $this->output->set_status_header(403); return $this->ejson(['error'=>'Sesi telah ditutup']); } $slot=intdiv(time(),$this->interval); $raw=$id.'.'.$slot; return $this->ejson(['token'=>$raw.'.'.hash_hmac('sha256',$raw,$item->secret),'remaining'=>$this->interval-(time()%$this->interval)]); }
        if($action!=='list') show_404(); $this->out('sessions',['items'=>$this->m->sessions()]);
    }
    public function scan() { $this->auth('siswa'); $this->out('scan'); }
    public function submit_scan() {
        $this->auth('siswa'); $this->post(); $token=$this->val('token'); $parts=explode('.',$token); $student=$this->m->student_for_user($this->user['id']);
        if(count($parts)!==3 || !ctype_digit($parts[0]) || !ctype_digit($parts[1]) || !preg_match('/^[a-f0-9]{64}$/',$parts[2]) || !$student) { $this->flash('Kode tidak valid. Silakan scan ulang.','danger'); $this->go('scan'); }
        $session=$this->m->find('sessions',(int)$parts[0]); $slot=intdiv(time(),$this->interval); $raw=$parts[0].'.'.$parts[1];
        if(!$session || !$session->is_open || (int)$parts[1]!==$slot || !hash_equals(hash_hmac('sha256',$raw,$session->secret),$parts[2])) { $this->flash('QR kedaluwarsa atau sesi telah ditutup. Silakan scan lagi.','danger'); $this->go('scan'); }
        if((int)$session->class_id!==(int)$student->class_id) { $this->flash('Sesi ini bukan untuk kelas Anda.','danger'); $this->go('scan'); }
        if($this->db->get_where('attendance',['session_id'=>$session->id,'student_id'=>$student->id])->row()) { $this->flash('Anda sudah tercatat pada sesi ini.','danger'); $this->go('scan'); }
        $ok=$this->m->save('attendance',['session_id'=>$session->id,'student_id'=>$student->id,'status'=>'Hadir','notes'=>'Scan QR','recorded_at'=>date('Y-m-d H:i:s')]); $this->flash($ok?'Presensi berhasil! Kehadiran Anda tercatat.':'Presensi gagal disimpan.',$ok?'success':'danger'); $this->go('index');
    }
    public function attendance($action='list',$id=0) {
        $this->auth('guru'); $id=(int)$id; $item=$id?$this->m->find('attendance',$id):null; if($id&&!$item) show_404();
        if($action==='delete') { $this->post(); $this->m->remove('attendance',$id); $this->flash('Presensi berhasil dihapus.'); $this->go('attendance'); }
        if($action==='save') { $this->post(); $session=(int)$this->val('session_id'); $student=(int)$this->val('student_id'); $status=$this->val('status'); $notes=$this->val('notes'); $ss=$this->m->find('sessions',$session); $st=$this->m->find('students',$student); $duplicate=$this->db->where(['session_id'=>$session,'student_id'=>$student])->where('id !=',$id)->count_all_results('attendance');
            if(!$ss||!$st||(int)$ss->class_id!==(int)$st->class_id||!in_array($status,['Hadir','Izin','Sakit','Alpa'],true)||mb_strlen($notes)>200||$duplicate) { $this->flash('Periksa sesi, siswa, kelas yang sama, dan data presensi ganda.','danger'); $this->go('attendance/'.($id?'edit/'.$id:'add')); }
            $row=['session_id'=>$session,'student_id'=>$student,'status'=>$status,'notes'=>$notes]; if(!$id) $row['recorded_at']=date('Y-m-d H:i:s'); $this->m->save('attendance',$row,$id); $this->flash('Presensi berhasil disimpan.'); $this->go('attendance'); }
        if($action==='add'||$action==='edit') { $this->out('attendance_form',['item'=>$item,'sessions'=>$this->m->sessions(),'students'=>$this->m->students()]); return; }
        if($action!=='list') show_404(); $this->out('attendance',['items'=>$this->m->records()]);
    }
    public function heartbeat() { $this->auth(); return $this->ejson(['ok'=>true]); }
    private function presence($last) { return $last && (time()-strtotime($last))<=90 && (time()-strtotime($last))>=0; }
    public function live_students() {
        $this->auth('guru'); $items=$this->m->live_students(); $out=[];
        foreach ($items as $item) $out[]=['id'=>(int)$item->id,'name'=>$item->name,'class_name'=>$item->class_name,'username'=>$item->username,'online'=>$this->presence($item->last_seen),'last_seen'=>$item->last_seen];
        $this->output->set_header('Cache-Control: no-store'); return $this->ejson(['students'=>$out]);
    }
    public function student_profile($id=0) {
        $this->auth('guru'); $student=$this->m->student_detail((int)$id); if(!$student) show_404();
        $this->out('profile_detail',['student'=>$student,'online'=>$this->presence($student->last_seen)]);
    }
    public function avatar($id=0) {
        $this->auth(); $student=$this->m->student_detail((int)$id); if(!$student) show_404();
        if(!in_array($this->user['role'],['admin','guru'],true) && (int)$student->user_id!==(int)$this->user['id']) show_error('Tidak diizinkan.',403);
        $name=$student->avatar_filename; if(!$name || !preg_match('/^[a-f0-9]{32}\.jpg$/',$name)) show_404();
        $path=APPPATH.'private_media/avatars/'.$name; if(!is_file($path)) show_404();
        $this->output->set_content_type('image/jpeg')->set_header('Cache-Control: private, no-store')->set_output(file_get_contents($path));
    }
    // Foto dibaca sebagai gambar, dibatasi ukuran, lalu dienkode ulang oleh GD.
    private function make_avatar() {
        if (!isset($_FILES['avatar']) || $_FILES['avatar']['error']===UPLOAD_ERR_NO_FILE) return null;
        $file=$_FILES['avatar'];
        if ($file['error']!==UPLOAD_ERR_OK || $file['size']>2097152 || !is_uploaded_file($file['tmp_name'])) throw new RuntimeException('Unggah foto JPG atau PNG maksimal 2 MB.');
        if (!function_exists('imagecreatefromstring')) throw new RuntimeException('Ekstensi PHP GD belum aktif. Lihat README untuk mengaktifkannya.');
        $data=file_get_contents($file['tmp_name']); $info=@getimagesizefromstring($data);
        if (!$info || !in_array($info['mime'],['image/jpeg','image/png'],true) || $info[0]>5000 || $info[1]>5000 || $info[0]*$info[1]>16000000) throw new RuntimeException('Foto harus JPG/PNG valid dan tidak lebih dari 16 megapiksel.');
        $image=@imagecreatefromstring($data); if(!$image) throw new RuntimeException('Foto tidak dapat dibaca.');
        $ratio=min(1,512/max($info[0],$info[1])); $w=max(1,(int)round($info[0]*$ratio)); $h=max(1,(int)round($info[1]*$ratio));
        $output=imagecreatetruecolor($w,$h); $white=imagecolorallocate($output,255,255,255); imagefill($output,0,0,$white); imagecopyresampled($output,$image,0,0,0,0,$w,$h,$info[0],$info[1]);
        $dir=APPPATH.'private_media/avatars/'; if(!is_dir($dir) && !mkdir($dir,0755,true)) throw new RuntimeException('Folder foto tidak dapat dibuat.');
        $filename=bin2hex(random_bytes(16)).'.jpg'; $ok=imagejpeg($output,$dir.$filename,85); imagedestroy($image); imagedestroy($output); if(!$ok) throw new RuntimeException('Foto tidak dapat disimpan.'); return $filename;
    }
    public function profile() {
        if ($this->user && $this->user['role']!=='siswa') { $this->staff_profile(); return; }
        $this->auth('siswa'); $own=$this->m->student_for_user($this->user['id']); if(!$own) show_error('Profil siswa tidak ditemukan.',404); $student=$this->m->student_detail($own->id);
        if($this->input->method()==='post') {
            $name=$this->val('name'); $username=$this->val('username'); $bio=$this->val('bio');
            $taken=$this->db->where('username',$username)->where('id !=',(int)$this->user['id'])->count_all_results('users');
            if($name==='' || mb_strlen($name)>100 || !preg_match('/^[A-Za-z0-9_.-]{3,40}$/',$username) || mb_strlen($bio)>240 || $taken) { $this->flash('Periksa nama, username unik (3–40 karakter), dan bio maksimal 240 karakter.','danger'); $this->go('profile'); }
            try { $avatar=$this->make_avatar(); } catch (RuntimeException $e) { $this->flash($e->getMessage(),'danger'); $this->go('profile'); }
            $row=['bio'=>$bio,'updated_at'=>date('Y-m-d H:i:s')]; if($avatar) $row['avatar_filename']=$avatar;
            $this->db->trans_start(); $this->m->save('users',['name'=>$name,'username'=>$username],$this->user['id']); $this->m->save('students',['name'=>$name],$student->id);
            if($this->db->get_where('student_profiles',['student_id'=>$student->id])->row()) $this->db->where('student_id',$student->id)->update('student_profiles',$row);
            else { $row['student_id']=$student->id; $this->db->insert('student_profiles',$row); }
            $this->db->trans_complete();
            if(!$this->db->trans_status()) { if($avatar) @unlink(APPPATH.'private_media/avatars/'.$avatar); $this->flash('Profil gagal disimpan.','danger'); $this->go('profile'); }
            if($avatar && $student->avatar_filename && preg_match('/^[a-f0-9]{32}\.jpg$/',$student->avatar_filename)) @unlink(APPPATH.'private_media/avatars/'.$student->avatar_filename);
            $this->flash('Profil berhasil diperbarui.'); $this->go('profile');
        }
        $this->out('profile',['student'=>$student]);
    }
    public function staff_profile() {
        $this->auth('guru'); $account=$this->m->find('users',$this->user['id']);
        $profile=$this->db->get_where('staff_profiles',['user_id'=>$account->id])->row();
        if($this->input->method()==='post') {
            $name=$this->val('name'); $username=$this->val('username'); $bio=$this->val('bio');
            $taken=$this->db->where('username',$username)->where('id !=',(int)$account->id)->count_all_results('users');
            if($name==='' || mb_strlen($name)>100 || !preg_match('/^[A-Za-z0-9_.-]{3,40}$/',$username) || mb_strlen($bio)>240 || $taken) { $this->flash('Periksa nama, username unik, dan bio maksimal 240 karakter.','danger'); $this->go('profile'); }
            try { $avatar=$this->make_avatar(); } catch(RuntimeException $e) { $this->flash($e->getMessage(),'danger'); $this->go('profile'); }
            $row=['bio'=>$bio,'updated_at'=>date('Y-m-d H:i:s')]; if($avatar) $row['avatar_filename']=$avatar;
            $this->db->trans_start(); $this->m->save('users',['name'=>$name,'username'=>$username],$account->id);
            if($profile) $this->db->where('user_id',$account->id)->update('staff_profiles',$row); else { $row['user_id']=$account->id; $this->db->insert('staff_profiles',$row); }
            $this->db->trans_complete();
            if(!$this->db->trans_status()) { if($avatar) @unlink(APPPATH.'private_media/avatars/'.$avatar); $this->flash('Profil gagal disimpan.','danger'); $this->go('profile'); }
            if($avatar && $profile && $profile->avatar_filename && preg_match('/^[a-f0-9]{32}\.jpg$/',$profile->avatar_filename)) @unlink(APPPATH.'private_media/avatars/'.$profile->avatar_filename);
            $this->flash('Profil berhasil diperbarui.'); $this->go('profile');
        }
        $this->out('staff_profile',['account'=>$account,'profile'=>$profile]);
    }
    public function staff_avatar($id=0) {
        $this->auth(); $id=(int)$id;
        if($this->user['role']!=='admin' && (int)$this->user['id']!==$id) show_error('Tidak diizinkan.',403);
        $profile=$this->db->get_where('staff_profiles',['user_id'=>$id])->row();
        if(!$profile || !preg_match('/^[a-f0-9]{32}\.jpg$/',(string)$profile->avatar_filename)) show_404();
        $path=APPPATH.'private_media/avatars/'.$profile->avatar_filename; if(!is_file($path)) show_404();
        $this->output->set_content_type('image/jpeg')->set_header('Cache-Control: private, no-store')->set_output(file_get_contents($path));
    }
    public function teachers() {
        $this->auth('admin');
        $items=$this->db->select('users.id,users.name,users.username,user_activity.last_seen')->from('users')->join('user_activity','user_activity.user_id=users.id','left')->where('users.role','guru')->order_by('users.name')->get()->result();
        foreach($items as $u) $u->online=$this->presence($u->last_seen);
        $this->out('teachers',['items'=>$items]);
    }
    public function live_teachers() {
        $this->auth('admin'); $items=$this->db->select('users.id,users.name,users.username,user_activity.last_seen')->from('users')->join('user_activity','user_activity.user_id=users.id','left')->where('users.role','guru')->get()->result(); $out=[];
        foreach($items as $u) $out[]=['id'=>(int)$u->id,'name'=>$u->name,'username'=>$u->username,'last_seen'=>$u->last_seen,'online'=>$this->presence($u->last_seen)];
        $this->output->set_header('Cache-Control: no-store'); return $this->ejson(['teachers'=>$out]);
    }
    public function teacher_detail($id=0) {
        $this->auth('admin'); $account=$this->db->get_where('users',['id'=>(int)$id,'role'=>'guru'])->row(); if(!$account) show_404();
        $profile=$this->db->get_where('staff_profiles',['user_id'=>$account->id])->row(); $activity=$this->db->get_where('user_activity',['user_id'=>$account->id])->row();
        $this->out('teacher_detail',['account'=>$account,'profile'=>$profile,'activity'=>$activity,'online'=>$this->presence($activity?$activity->last_seen:null),'assignments'=>$this->m->teaching($account->id)]);
    }
    public function teaching() { $this->auth('guru'); $this->out('teaching',['items'=>$this->m->teaching($this->user['role']==='guru'?$this->user['id']:null)]); }
    public function search() {
        $this->auth(); $q=trim((string)$this->input->get('q')); $out=[]; if(mb_strlen($q)<2) return $this->ejson(['results'=>[]]); $q=mb_substr($q,0,60);
        $staff=$this->user['role']!=='siswa';
        $menu=$staff?['Ringkasan'=>'index','Data kelas'=>'classes','Data siswa'=>'students','Sesi dan QR'=>'sessions','Data presensi'=>'attendance','Pembagian mengajar'=>'teaching','Profil saya'=>'profile','Pusat bantuan'=>'guide']:['Beranda'=>'index','Scan presensi'=>'scan','Profil saya'=>'profile','Pusat bantuan'=>'guide'];
        if($this->user['role']==='admin') $menu['Data guru']='teachers';
        foreach($menu as $name=>$route) if(mb_stripos($name,$q)!==false) $out[]=['label'=>$name,'kind'=>'Menu','url'=>site_url('app/'.$route)];
        if($staff) {
            foreach($this->db->like('name',$q)->limit(5)->get('classes')->result() as $x) $out[]=['label'=>$x->name,'kind'=>'Kelas','url'=>site_url('app/classes')];
            foreach($this->db->like('title',$q)->or_like('subject',$q)->limit(5)->get('sessions')->result() as $x) $out[]=['label'=>$x->title.($x->subject?' · '.$x->subject:''),'kind'=>'Sesi','url'=>site_url('app/sessions')];
            foreach($this->db->like('name',$q)->limit(5)->get('students')->result() as $x) $out[]=['label'=>$x->name,'kind'=>'Siswa','url'=>site_url('app/student_profile/'.$x->id)];
            if($this->user['role']==='admin') foreach($this->db->where('role','guru')->group_start()->like('name',$q)->or_like('username',$q)->group_end()->limit(5)->get('users')->result() as $x) $out[]=['label'=>$x->name,'kind'=>'Guru','url'=>site_url('app/teacher_detail/'.$x->id)];
        } else { $own=$this->m->student_for_user($this->user['id']); if($own) foreach($this->db->where('class_id',$own->class_id)->group_start()->like('title',$q)->or_like('subject',$q)->group_end()->limit(5)->get('sessions')->result() as $x) $out[]=['label'=>$x->title.($x->subject?' · '.$x->subject:''),'kind'=>'Sesi kelas saya','url'=>site_url('app/index')]; }
        $this->output->set_header('Cache-Control: no-store'); return $this->ejson(['results'=>array_slice($out,0,15)]);
    }
    public function password() {
        $this->auth();
        if ($this->input->method()==='post') {
            $account=$this->m->find('users',$this->user['id']); $old=(string)$this->input->post('old_password'); $new=(string)$this->input->post('new_password'); $confirm=(string)$this->input->post('confirm_password');
            if (!$account || !password_verify($old,$account->password_hash) || strlen($new)<8 || $new!==$confirm) { $this->flash('Periksa kata sandi lama dan pastikan kata sandi baru sama, minimal 8 karakter.','danger'); $this->go('password'); }
            $this->m->save('users',['password_hash'=>password_hash($new,PASSWORD_DEFAULT)],$account->id); $this->session->sess_regenerate(TRUE); $this->flash('Kata sandi berhasil diubah.'); $this->go('password');
        }
        $this->out('password');
    }
    public function guide() { $this->auth(); $this->out('guide'); }
}
