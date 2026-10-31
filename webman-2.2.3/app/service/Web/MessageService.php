<?php

namespace app\service\Web;

use app\model\Message;
use Exception;
use app\util\GlobalMsg;

class MessageService
{

    public static function saveData(array $where = [], array $data = [])
    {
        if (empty($data['title'])) {
            throw new Exception('反馈标题不能为空');
        }
        if (empty($data['content'])) {
            throw new Exception('反馈内容不能为空');
        }

        $message = new Message();

        isset($data['real_name']) && $message->real_name = $data['real_name'];
        isset($data['mobile']) && $message->mobile = $data['mobile'];
        isset($data['email']) && $message->email = $data['email'];
        isset($data['title']) && $message->title = $data['title'];
        isset($data['content']) && $message->content = $data['content'];
        isset($data['pics']) && $message->pics = implode(',', $data['pics']);
        isset($data['ip']) && $message->ip = $data['ip'];

        $res = $message->save();
        if ($res == false) {
            throw new Exception(GlobalMsg::SAVE_FAIL);
        }
        return $res;
    }
}
