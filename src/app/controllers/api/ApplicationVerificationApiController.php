<?php
declare(strict_types=1);
require_once __DIR__ . '/../../core/Auth.php';
require_once __DIR__ . '/../../core/Response.php';
require_once __DIR__ . '/../../models/ApplicationVerification.php';

class ApplicationVerificationApiController
{
    public function queue(array $p): void
    {
        $u=Auth::requireApiRole(['board_member']); $b=$this->id($p['boardId']??null);$s=$this->id($p['sessionId']??null);
        if(!$b||!$s){Response::json(422,false,null,'Invalid board or session ID.');return;}
        $data=ApplicationVerification::queue($b,$s,(int)$u['sub']); if($data===null){Response::json(403,false,null,'You are not a member of this board.');return;}
        Response::json(200,true,$data,'Application queue retrieved.');
    }
    public function workspace(array $p): void
    {
        $u=Auth::requireApiRole(['board_member']); $ids=$this->ids($p, true);
        if (!$ids) { Response::json(422,false,null,'Invalid board, session, or application ID.'); return; }
        $data=ApplicationVerification::workspace(...$ids, (int)$u['sub']);
        if ($data===null) { Response::json(404,false,null,'Application is not assigned to this session.'); return; }
        Response::json(200,true,$data,'Application workspace retrieved.');
    }
    public function saveField(array $p): void
    {
        $u=Auth::requireApiRole(['board_member']); $ids=$this->ids($p, true); $b=$this->body();
        $v=(string)($b['verification']??''); $vis=(string)($b['note_visibility']??'private');
        if (!$ids || !$this->positive($b['field_id']??null) || !in_array($v,['verified','flagged','pending'],true) || !in_array($vis,['private','board'],true)) { Response::json(422,false,null,'field_id, verification, and note_visibility are invalid.'); return; }
        $ok=ApplicationVerification::saveField(...$ids,(int)$b['field_id'],(int)$u['sub'],$v,isset($b['note'])?(string)$b['note']:null,$vis);
        Response::json($ok?200:403,$ok,null,$ok?'Field verification saved.':'You are not an authorized writer for this session.');
    }
    public function remarks(array $p): void
    { $u=Auth::requireApiRole(['board_member']); $b=$this->id($p['boardId']??null); $a=$this->id($p['applicationId']??null); if(!$b||!$a){Response::json(422,false,null,'Invalid ID.');return;} Response::json(200,true,ApplicationVerification::remarks($b,$a,(int)$u['sub']),'Remarks retrieved.'); }
    public function createRemark(array $p): void
    { $u=Auth::requireApiRole(['board_member']); [$b,$a]=$this->remarkIds($p); $x=$this->remarkBody(); if(!$b||!$a||$x===null){Response::json(422,false,null,'Invalid ID or remark.');return;} $id=ApplicationVerification::createRemark($b,$a,(int)$u['sub'],$x[0],$x[1]); Response::json($id?201:403,$id!==null,$id?$this->row($id,$b,$a):null,$id?'Remark created.':'Remark cannot be created.'); }
    public function updateRemark(array $p): void
    { $u=Auth::requireApiRole(['board_member']); $id=$this->id($p['remarkId']??null);$b=$this->id($p['boardId']??null);$a=$this->id($p['applicationId']??null);$x=$this->remarkBody();if(!$id||!$b||!$a||$x===null){Response::json(422,false,null,'Invalid ID or remark.');return;} $ok=ApplicationVerification::updateRemark($id,$b,$a,(int)$u['sub'],$x[0],$x[1]);Response::json($ok?200:404,$ok,null,$ok?'Remark updated.':'Remark not found.'); }
    public function deleteRemark(array $p): void
    { $u=Auth::requireApiRole(['board_member']);$id=$this->id($p['remarkId']??null);$b=$this->id($p['boardId']??null);$a=$this->id($p['applicationId']??null);$ok=$id&&$b&&$a&&ApplicationVerification::deleteRemark($id,$b,$a,(int)$u['sub']);Response::json($ok?200:404,$ok,null,$ok?'Remark deleted.':'Remark not found.'); }
    private function body():array{return json_decode(file_get_contents('php://input'),true)??[];}
    private function ids(array $p,bool $app):?array{$x=[$this->id($p['boardId']??null),$this->id($p['sessionId']??null)];if($app)$x[]=$this->id($p['applicationId']??null);return in_array(null,$x,true)?null:$x;}
    private function remarkIds(array $p):array{return[$this->id($p['boardId']??null),$this->id($p['applicationId']??null)];}
    private function id(mixed $x):?int{$x=filter_var($x,FILTER_VALIDATE_INT);return $x!==false&&$x>0?$x:null;}
    private function positive(mixed $x):bool{return $this->id($x)!==null;}
    private function remarkBody():?array{$b=$this->body();$t=trim((string)($b['comment']??''));$v=(string)($b['visibility']??'private');return $t!==''&&mb_strlen($t)<=5000&&in_array($v,['private','board'],true)?[$t,$v]:null;}
    private function row(int $id,int $b,int $a):array{return['id'=>$id,'board_id'=>$b,'application_id'=>$a];}
}
