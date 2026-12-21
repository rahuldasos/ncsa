<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use App\Models\{User,Role};
use Illuminate\Support\Facades\Hash;
class CreateAdmin extends Command {
 protected $signature='ncsa:admin {email} {--name=Administrator}';protected $description='Create the first administrator with a random password';
 public function handle(){if(!filter_var($this->argument('email'),FILTER_VALIDATE_EMAIL)){ $this->error('A valid email is required.');return 1;}if(User::where('email',$this->argument('email'))->exists()){$this->error('An account with this email already exists.');return 1;}$password=bin2hex(random_bytes(6)).'N7';$user=User::create(['name'=>$this->option('name'),'email'=>$this->argument('email'),'password'=>Hash::make($password),'is_student'=>false,'is_active'=>true]);$role=Role::firstOrCreate(['slug'=>'super-admin'],['name'=>'Super Administrator','permissions'=>['*']]);$user->roles()->attach($role);$this->info('Administrator created. Save this password; it will not be displayed again.');$this->line('Email: '.$user->email);$this->line('Password: '.$password);return 0;}
}
