<?php
declare(strict_types=1);
final class MonitoringController
{
    public function __construct(private AuthService $auth,private MonitoringService $monitor,private ?SmartChargingService $smartCharging=null){
        $this->smartCharging ??= new SmartChargingService();
    }
    private function guard():void{if(!$this->auth->check())tms_redirect('/login');}
    private function csrf():void{if(!tms_verify_csrf($_POST['csrf']??null))throw new RuntimeException('Phiên không hợp lệ.');}
    public function index():void{$this->guard();tms_view('monitoring.index',['data'=>$this->monitor->snapshot(),'smartCharging'=>$this->smartCharging->status(),'flash'=>tms_pull_flash(),'csrf'=>tms_csrf_token()]);}
    public function api():void{$this->guard();tms_session_release();header('Content-Type: application/json; charset=utf-8');header('Cache-Control: no-store');echo json_encode($this->monitor->snapshot(),JSON_UNESCAPED_UNICODE);}
    public function smartChargingSave():void{
        $this->guard();
        try{
            $this->csrf();
            $result=$this->smartCharging->save([
                'enabled'=>($_POST['enabled']??'')==='1',
                'plug_ip'=>(string)($_POST['plug_ip']??''),
                'plug_token'=>(string)($_POST['plug_token']??''),
                'on_percent'=>(int)($_POST['on_percent']??40),
                'alert_percent'=>(int)($_POST['alert_percent']??25),
                'off_percent'=>(int)($_POST['off_percent']??80),
                'notify_telegram'=>($_POST['notify_telegram']??'')==='1',
            ]);
            tms_flash($result['ok']?'success':'error',$result['message']);
        }catch(Throwable $e){tms_flash('error',$e->getMessage());}
        tms_redirect('/monitoring');
    }
    public function smartChargingTest():void{
        $this->guard();
        try{
            $this->csrf();
            $result=$this->smartCharging->testPlug(($_POST['power']??'')==='on');
            tms_flash($result['ok']?'success':'error',$result['message']);
        }catch(Throwable $e){tms_flash('error',$e->getMessage());}
        tms_redirect('/monitoring');
    }
}
