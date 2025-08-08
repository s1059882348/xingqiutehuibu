<?php
//include_once('UmengNotification.php');

class AndroidNotification extends UmengNotification {
	// The array for payload, please see API doc for more information
	protected $androidPayload = array(
                "display_type"  =>  "notification",
                "body"         	=>  array(
                "ticker"       =>   NULL,
                "title"        => NULL,
                "text"         => NULL,
                //"icon"       => "xx", 
                //largeIcon    => "xx",
                "play_vibrate" => "true", 
                "play_lights"  => "true",
                "play_sound"   => "true",
                "after_open"   => NULL,
                //"url"        => "xx",
                //"activity"   => "xx",
                //custom       => "xx"
														),
                //"extra"       => array("key1" => "value1", "key2" => "value2")
								);
	// Keys can be set in the payload level
	protected $PAYLOAD_KEYS = array("display_type");

	// Keys can be set in the body level
	protected $BODY_KEYS    = array("ticker", "title", "text", "builder_id", "icon", "largeIcon", "img", "play_vibrate", "play_lights", "play_sound", "after_open", "url", "activity", "custom");

	function __construct() {
		parent::__construct();
                global $config;
                $cfg = $config['platform']['umeng'];
                $this->data['appkey'] = $cfg['androidAppkey'];
                $this->appMasterSecret = $cfg['androidAppMasterSecret'];
		$this->data["payload"] = $this->androidPayload;
		$this->data["production_mode"] = "true";
	}
        
        /**
         * 广播(broadcast): 向安装该App的所有设备发送消息。
         */
        function sendAndroidBroadcast($ticker, $title, $text,$img, $action, $extra = NULL,$custom) {
                try {
                        $this->data["type"] = "broadcast";
                        $this->setPredefinedKeyValue("ticker",           $ticker);
                        $this->setPredefinedKeyValue("title",            $title);
                        $this->setPredefinedKeyValue("text",             $text);
						$this->setPredefinedKeyValue("img",             $img);
                        $this->setPredefinedKeyValue("after_open",       $action);
						$this->setPredefinedKeyValue("custom",      $custom );
                        $this->setExtraField($extra);
                        return $this->send();
                    } catch (Exception $e) {
                            throw new \Exception(__CLASS__." Caught exception: " . $e->getMessage());
                    }
        }
        
        /**
         * 单播(unicast): 向指定的设备发送消息，包括向单个device_token或者单个alias发消息。
         */
	function sendAndroidUnicast($device_token, $ticker, $title, $text, $desc, $action, $extra = NULL) {
		try {
			// Set your device tokens here
                        $this->data["type"] = "unicast";
			$this->setPredefinedKeyValue("device_tokens",    $device_token); 
			$this->setPredefinedKeyValue("ticker",           $ticker);
			$this->setPredefinedKeyValue("title",            $title);
			$this->setPredefinedKeyValue("text",             $text);
			$this->setPredefinedKeyValue("after_open",       $action);
			// Set extra fields
			$this->setExtraField($extra);
			$this->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}
        
        /**
         * 文件播(filecast): 开发者将批量的device_token或者alias存放到文件, 通过文件ID进行消息发送。
         */
	function sendAndroidFilecast($ticker, $title, $text, $action, $file) {
		try {
                        $this->data["type"] = "filecast";
                        $this->data["file_id"]  = NULL;
			$this->setPredefinedKeyValue("ticker",           $ticker);
			$this->setPredefinedKeyValue("title",            $title);
			$this->setPredefinedKeyValue("text",             $text);
			$this->setPredefinedKeyValue("after_open",       $action);  //go to app
			// Upload your device tokens, and use '\n' to split them if there are multiple tokens
			$this->uploadContents("aa"."\n"."bb");
			$this->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}
        
        /**
         * 组播(groupcast): 向满足特定条件的设备集合发送消息，例如: "特定版本"、"特定地域"等。友盟消息推送
         */
	function sendAndroidGroupcast() {
		try {
                        /* 
                        *  Construct the filter condition:
                        *  "where": 
                        *	{
                        *		"and": 
                        *		[
                        *			{"tag":"test"},
                        *			{"tag":"Test"}
                        *		]
                        *	}
                        */
			$filter = array(
                                "where" => array(
                                        "and" 	=>  array(
                                                array(
                                                        "tag" => "test"
                                                        ),
                                                array(
                                                        "tag" => "Test"
                                                )
                                        )
                                )
                        );
                        $this->data["type"] = "groupcast";
                        $this->data["filter"]  = NULL;
                        
			// Set the filter condition
			$this->setPredefinedKeyValue("filter",           $filter);
			$this->setPredefinedKeyValue("ticker",           "Android groupcast ticker");
			$this->setPredefinedKeyValue("title",            "Android groupcast title");
			$this->setPredefinedKeyValue("text",             "Android groupcast text");
			$this->setPredefinedKeyValue("after_open",       "go_app");
			// Set 'production_mode' to 'false' if it's a test device. 
			// For how to register a test device, please see the developer doc.
                        $this->setExtraField($extra);
			$this->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}
        
        /**
         * 自定义播(customizedcast): 开发者通过自有的alias进行推送, 可以针对单个或者一批alias进行推送，
         * 也可以将alias存放到文件进行发送。
         */
	function sendAndroidCustomizedcast($alias, $ticker, $title, $text, $desc, $action, $extra = NULL) {
		try {
                        $this->data["type"] = "customizedcast";
			// Set your alias here, and use comma to split them if there are multiple alias.
			// And if you have many alias, you can also upload a file containing these alias, then 
			// use file_id to send customized notification.
			$this->setPredefinedKeyValue("alias",            $alias);
			// Set your alias_type here
			$this->setPredefinedKeyValue("alias_type",       'xinmem');
			$this->setPredefinedKeyValue("ticker",           $ticker);
			$this->setPredefinedKeyValue("title",            $title);
			$this->setPredefinedKeyValue("text",             $text);
			$this->setPredefinedKeyValue("after_open",       $action);
                        $this->setExtraField($extra);
			$this->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}
        
        //return file_id if SUCCESS, else throw Exception with details.
	function uploadContents($content) {
		if ($this->data["appkey"] == NULL)
			throw new Exception("appkey should not be NULL!");
		if ($this->data["timestamp"] == NULL)
			throw new Exception("timestamp should not be NULL!");
		if (!is_string($content))
			throw new Exception("content should be a string!");

		$post = array("appkey" => $this->data["appkey"],
                        "timestamp"        => $this->data["timestamp"], 
                        "content"          => $content
                        );
		$url = $this->host . $this->uploadPath;
		$postBody = json_encode($post);
		$sign = md5("POST" . $url . $postBody . $this->appMasterSecret);
		$url = $url . "?sign=" . $sign;
		$ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                curl_setopt($ch, CURLOPT_BINARYTRANSFER, 1);
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 60);
                curl_setopt($ch, CURLOPT_TIMEOUT, 60);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $postBody);
                $result = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $curlErrNo = curl_errno($ch);
                $curlErr = curl_error($ch);  
                curl_close($ch);
                print($result . "\r\n");
                if ($httpCode == "0") //time out 
                        throw new Exception("Curl error number:" . $curlErrNo . " , Curl error details:" . $curlErr . "\r\n");
                else if ($httpCode != "200") //we did send the notifition out and got a non-200 response
                        throw new Exception("http code:" . $httpCode . " details:" . $result . "\r\n");
                $returnData = json_decode($result, TRUE);
                if ($returnData["ret"] == "FAIL")
                        throw new Exception("Failed to upload file, details:" . $result . "\r\n");
                else
                        $this->data["file_id"] = $returnData["data"]["file_id"];
	}

	function getFileId() {
		if (array_key_exists("file_id", $this->data))
			return $this->data["file_id"];
		return NULL;
	}
        

	// Set key/value for $data array, for the keys which can be set please see $DATA_KEYS, $PAYLOAD_KEYS, $BODY_KEYS, $POLICY_KEYS
	function setPredefinedKeyValue($key, $value) {
		if (!is_string($key))
			throw new Exception("key should be a string!");

		if (in_array($key, $this->DATA_KEYS)) {
			$this->data[$key] = $value;
		} else if (in_array($key, $this->PAYLOAD_KEYS)) {
			$this->data["payload"][$key] = $value;
			if ($key == "display_type" && $value == "message") {
				$this->data["payload"]["body"]["ticker"] = "";
				$this->data["payload"]["body"]["title"] = "";
				$this->data["payload"]["body"]["text"] = "";
				$this->data["payload"]["body"]["after_open"] = "";
				if (!array_key_exists("custom", $this->data["payload"]["body"])) {
					$this->data["payload"]["body"]["custom"] = NULL;
				}
			}
		} else if (in_array($key, $this->BODY_KEYS)) {
			$this->data["payload"]["body"][$key] = $value;
			if ($key == "after_open" && $value == "go_custom" && !array_key_exists("custom", $this->data["payload"]["body"])) {
				$this->data["payload"]["body"]["custom"] = NULL;
			}
		} else if (in_array($key, $this->POLICY_KEYS)) {
			$this->data["policy"][$key] = $value;
		} else {
			if ($key == "payload" || $key == "body" || $key == "policy" || $key == "extra") {
				throw new Exception("You don't need to set value for ${key} , just set values for the sub keys in it.");
			} else {
				throw new Exception("Unknown key: ${key}");
			}
		}
	}

	// Set extra key/value for Android notification
	function setExtraField($extra) {
            if($extra){
                if(is_array($extra)){
                    foreach ($extra as $key => $ext) {
                        if (!is_string($key))
                                throw new Exception("key should be a string!");
                        $this->data["payload"]["extra"][$key] = $ext;
                    }
                }
            }
		
	}
}