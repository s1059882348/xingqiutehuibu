<?php

class MainTask extends \Phalcon\Cli\Task
{

    public function mainAction($params)
    {
        global $config;
        $apiUrl = "http://pub.zhongguowangshi.com/rss";
        $rssConfig = $config['rss'];
        $params['appId'] = $rssConfig['appId'];
        $params['timeStamp'] = $this->getMillisecond();
        //拼接sign
        $str = "appId={$rssConfig['appId']}&appKey={$rssConfig['appKey']}&timeStamp={$params['timeStamp']}";
        $sign = sha1($str);
        $params['sign'] = $sign;
        $params['channelId'] = $rssConfig['channelId'];

        //请求接口获取数据
        $curl = new \Curl();
        $xmlData = $curl->post($apiUrl, $params);
        $xmlData = $this->objectToArray(simplexml_load_string($xmlData, 'SimpleXMLElement', LIBXML_NOCDATA));//xml转数组
        $xmlData = $xmlData['channel']['item'];

        $data['chanIds'] = array($config['rssChannel']);//默认归属于新华社RSS频道
        $data['cate'] = 2;//默认文章
        foreach ($xmlData as $xml) {
            //组织数据
            $data['title'] = $xml['title'];
            $data['image'] = $xml['image'];
            $data['content'] = $xml['description'];
            $data['video'] = $xml['videoUrl'];
            $data['src'] = $xml['source'];
            $data['update_time'] = date('Y-m-d H:i:s', strtotime($xml['updateDate']));
            $contentRssModel = new \ContentRss();
            $contentRss = $contentRssModel->findFirst(//查找与此xml对应的文章，也用于后续curd判断
                [
                    'columns' => 'id',
                    'conditions' => "link = :link:",
                    'bind' => [
                        'link' => $xml['link'],
                    ]
                ]
            );
            if ($xml['evacuate'] == 0 && $contentRss === false) {//稿件状态（0：正常，2：改稿，3：撤稿）
                $cid = \Article::openApiSave(null, $data);
                if ($cid) {
                    $contentRssModel->link = $xml['link'];
                    $contentRssModel->evacuate = $xml['evacuate'];
                    $contentRssModel->cid = $cid;
                    $contentRssModel->save();
                };
            } elseif ($xml['evacuate'] == 2 && $contentRss !== false) {
                $cid = \Article::openApiSave($contentRss->cid, $data);
                if ($cid) {
                    $contentRss->evacuate = $xml['evacuate'];
                    $contentRssModel->save();
                }
            } elseif ($xml['evacuate'] == 3 && $contentRss !== false) {
                $res = \Article::adminDeleteOne($contentRss->cid);
                $res && $contentRss->delete();
            }
        }

    }

    private function objectToArray($e)
    {
        $e = (array)$e;
        foreach ($e as $k => $v) {
            if (gettype($v) == 'resource') return;
            if (gettype($v) == 'object' || gettype($v) == 'array')
                $e[$k] = (array)$this->objectToArray($v);
        }
        return $e;
    }

    private function getMillisecond()
    {
        list($t1, $t2) = explode(' ', microtime());
        return (float)sprintf('%.0f', (floatval($t1) + floatval($t2)) * 1000);
    }

    //任务测试
    public function testAction()
    {
        $url = "/data/wwwroot/xinmem2.0/public/uploadfiles/task.txt";
        file_put_contents($url, date('Y-m-d h:i:s', time()) . '-------------------tasktest=' . PHP_EOL, FILE_APPEND);
    }


    //积分任务定时任务（积分任务状态status的改变）
    public function taskAutoRunAction()
    {
        $rows = \ScoreTask::adminGetAllList();
        for ($i = 0; $i < count($rows); $i++) {
            //根据活动时间确定活动状态
            $rows[$i]['status'] = $this->judge_act_status($rows[$i]['start_time'], $rows[$i]['end_time']);
            if ($rows[$i]['status'] == 2) {
                //剩余积分是否足够
                $data = \ScoreTask::adminGetOne($rows[$i]['id']);
                $diff_score = $data['score'];
                if ($data['type'] == 1) {
                    if ($data['rec_score'] > $diff_score) {
                        $rows[$i]['status'] = 3;
                    }
                } else if ($data['type'] == 2) {
                    if ($data['max_score'] > $diff_score) {
                        $rows[$i]['status'] = 3;
                    }
                }
            }
            //更改活动发布状态
            if ($rows[$i]['pub'] == 1 && $rows[$i]['status'] != 2) {
                $rows[$i]['pub'] = 0;
            }
        }
        \ScoreTask::adminSaveStatus($rows);
    }

    /**
     * 根据活动时间确定活动状态（1未开始，2进行中。3已结束）
     * @param $start_time  活动开始时间
     * @param $end_time  活动结束时间
     * @return int   返回活动状态
     */
    public function judge_act_status($start_time, $end_time)
    {
        $now_time = time();
        if ($start_time == 0 || $now_time >= $start_time) {
            if ($end_time == 0) {
                $status = 2;
            } else if ($now_time > $end_time) {
                $status = 3;
            } else {
                $status = 2;
            }
        } else {
            $status = 1;
        }
        return $status;
    }

    public function checkOrderAction()
    {
        $config = require __DIR__ . '/../../config/config.php';
        //任务日志地址
        $url = "/data/wwwroot/jmtv/public/uploadfiles/task_log.txt";
        $pay_time = $config['pay_time'];
        $orders = \ShopOrder::find(
            [
                "stat = 1 and order_status = 5"
            ]
        );
        $this->db->begin();
        foreach ($orders as $order) {
            if (time() - $order->order_time >= $pay_time) {
                file_put_contents($url,date('Y-m-d h:i:s',time()).PHP_EOL,FILE_APPEND);
                $order_num = $order->order_num;
                $oid = $order->id;
//                $order->order_status = 8;
                $order->stat = 0;
                $point_total = $order->point;
                $uid = $order->buy_uid;
                if(!$order->save()){
                    $this->db->rollback();exit;
                }
                //返还积分
                $res = \User::findFirst('id=' . $uid);
                $res->score += $point_total;
                $res->cost -= $point_total;
                if(!$res->save()){
                    $this->db->rollback();exit;
                }
                //积分日志
//                $score = [
//                    'type' => 7,
//                    'uid' => $uid,
//                    'gid' => 0,
//                    'add' => 1,
//                    'score' => $point_total,
//                    'style' => 1,
//                    'is_read' => 0,
//                    'cid' => 0,
//                    'score_task_id' => 0,
//                    'order_no' => 0,
//                    'comment_id' => 0,
//                    'topic_posts_id' => 0,
//                ];
//
//                $model = new \UserScore();
//                $model->save($score);
                $orderCommoditys = \OrderCommodity::find(["order_id = $oid and stat = 1"]);
                foreach ($orderCommoditys as $orderCommodity) {
                    $cid = $orderCommodity->commodity_id;
                    $number = $orderCommodity->number;
                    $orderCommodity->stat = 0;
                    if(!$orderCommodity->save()){
                        $this->db->rollback();exit;
                    }
                    $commodity = Commodity::findFirst(["stat = 1 and id = $cid"]);
                    $commodity->inventory += $number;
                    if(!$commodity->save()){
                        $this->db->rollback();exit;
                    }
                }

                file_put_contents($url,date('Y-m-d h:i:s',time()).'-------------------订单号：'.$order_num.PHP_EOL,FILE_APPEND);
            }
        }
        $this->db->commit();
    }

    //自动更新电子商品状态
    public function changeEticketStatusAction()
    {
        $rows = \ElectronicTicket::find("status = 1")->toArray();
        if ($rows) {
            for ($i = 0; $i < count($rows); $i++) {
                //根据截止时间确定活动状态
                if (time() > $rows[$i]['end_time']) {
                    $rows[$i]['status'] = 2;
                    $etciketids[] = $rows[$i]['id'];
                } else {
                    $rows[$i]['status'] = 1;
                }
                $eticket = \ElectronicTicket::findFirst("id = {$rows[$i]['id']}");
                $eticket->status = $rows[$i]['status'];
                $eticket->save();
            }
        }
        //过期失效商品
        $etcikets = \ElectronicTicket::find("status = 2")->toArray();
        $etciketids = array_column($etcikets, 'id');
        if ($etciketids) {
            //过期失效商品下线，商品库存清零
            $commoditys = \Commodity::find("etid in (" . implode(',', $etciketids) . ")");
            if ($commoditys) {
                foreach ($commoditys as $commodity) {
                    $commodity->publish = 0;
                    $commodity->inventory = 0;
                    $commodity->save();
                }
            }
            //消费码变已作废
            $consumption = \ElectronicConsumption::find("etid in (" . implode(',', $etciketids) . ") AND status = 1");
            if ($consumption) {
                foreach ($consumption as $item) {
                    $item->status = 4;
                    $item->save();
                }
            }

        }
    }


}