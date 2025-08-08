<?php
//include_once('UmengNotification.php');

class IOSNotification extends UmengNotification {
	// The array for payload, please see API doc for more information
	protected $iosPayload = array(
            "aps" => array(
                "alert"					=>  NULL
                //"badge"				=>  xx,
                //"sound"				=>	"xx",
                //"content-available"	=>	xx	
            )
            //"key1"	=>	"value1",
            //"key2"	=>	"value2"
        );

	// Keys can be set in the aps level
	protected $APS_KEYS    = array("alert", "badge", "sound", "content-available");

	function __construct() {
		parent::__construct();
                global $config;
                $cfg = $config['platform']['umeng'];
                $this->data['appkey'] = $cfg['IOSAppKey'];
                $this->data["production_mode"]  = $cfg['production_mode'];
                $this->appMasterSecret = $cfg['IOSAppMasterSecret'];
		$this->data["payload"] = $this->iosPayload;
	}
        
        /**
         * 广播(broadcast): 向安装该App的所有设备发送消息。
         */
	function sendIOSBroadcast($ticker, $title, $text, $action, $extra = NULL) {

		try {

			$this->data["type"] = "broadcast";
			$this->setPredefinedKeyValue("alert", "IOS 广播测试");
//                        $this->setPredefinedKeyValue("device_tokens",    "xx"); 
			$this->setPredefinedKeyValue("alert", $ticker);
			$this->setPredefinedKeyValue("badge", 0);
			$this->setPredefinedKeyValue("sound", "chime");

			// Set 'production_mode' to 'true' if your app is under production mode
			// Set customized fields
			$this->setCustomizedField($extra);
		return	$this->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}
        
        /**
         * 单播(unicast): 向指定的设备发送消息，包括向单个device_token或者单个alias发消息。
         */
	function sendIOSUnicast($device_token, $alert, $contentAvailable, $extra) {
		try {
                        $this->data["type"] = "unicast";
                        $this->data["device_tokens"] = NULL;
			// Set your device tokens here
			$this->setPredefinedKeyValue("device_tokens",    $device_token); 
			$this->setPredefinedKeyValue("alert", $alert);
			$this->setPredefinedKeyValue("content-available", $contentAvailable);
			$this->setPredefinedKeyValue("badge", 0);
			$this->setPredefinedKeyValue("sound", "chime");
			// Set 'production_mode' to 'true' if your app is under production mode
			// Set customized fields
			$this->setCustomizedField($extra);
			$this->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}

        /**
         * 文件播(filecast): 开发者将批量的device_token或者alias存放到文件, 通过文件ID进行消息发送。
         */
	function sendIOSFilecast() {
		try {
                        $this->data["type"] = "filecast";
                        $this->data["file_id"]  = NULL;
			$filecast->setPredefinedKeyValue("alert", "IOS 文件播测试");
			$filecast->setPredefinedKeyValue("badge", 0);
			$filecast->setPredefinedKeyValue("sound", "chime");
			// Set 'production_mode' to 'true' if your app is under production mode
			// Upload your device tokens, and use '\n' to split them if there are multiple tokens
			$filecast->uploadContents("aa"."\n"."bb");
			$filecast->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}

        /**
         * 组播(groupcast): 向满足特定条件的设备集合发送消息，例如: "特定版本"、"特定地域"等。友盟消息推送
         */
	function sendIOSGroupcast() {
		try {
			/* 
		 	 *  Construct the filter condition:
		 	 *  "where": 
		 	 *	{
    	 	 *		"and": 
    	 	 *		[
      	 	 *			{"tag":"iostest"}
    	 	 *		]
		 	 *	}
		 	 */
                        $filter = 	array(
                            "where" => 	array(
                                "and" 	=>  array(
                                    array(
                                        "tag" => "iostest"
                                    )
                                )
                            )
                        );
                        
                        $this->data["type"] = "groupcast";
                        $this->data["filter"]  = NULL;
			// Set the filter condition
			$this->setPredefinedKeyValue("filter",           $filter);
			$this->setPredefinedKeyValue("alert", "IOS 组播测试");
			$this->setPredefinedKeyValue("badge", 0);
			$this->setPredefinedKeyValue("sound", "chime");
			// Set 'production_mode' to 'true' if your app is under production mode
			$this->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}

        /**
         * 自定义播(customizedcast): 开发者通过自有的alias进行推送, 可以针对单个或者一批alias进行推送，
         * 也可以将alias存放到文件进行发送。
         */
	function sendIOSCustomizedcast($alias, $alert, $contentAvailable, $extra) {
		try {
                        $this->data["type"] = "customizedcast";
			// Set your alias here, and use comma to split them if there are multiple alias.
			// And if you have many alias, you can also upload a file containing these alias, then 
			// use file_id to send customized notification.
			$this->setPredefinedKeyValue("alias", $alias);
			// Set your alias_type here
			$this->setPredefinedKeyValue("alias_type", 'xinmem');
			$this->setPredefinedKeyValue("alert", $alert);
                        $this->setPredefinedKeyValue("content-available", $contentAvailable);
			$this->setPredefinedKeyValue("badge", 0);
			$this->setPredefinedKeyValue("sound", "chime");
			// Set customized fields
			$this->setCustomizedField($extra);
			$this->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}

	// Set key/value for $data array, for the keys which can be set please see $DATA_KEYS, $PAYLOAD_KEYS, $BODY_KEYS, $POLICY_KEYS
	function setPredefinedKeyValue($key, $value) {
		if (!is_string($key))
			throw new Exception("key should be a string!");
		if (in_array($key, $this->DATA_KEYS)) {
			$this->data[$key] = $value;
		} else if (in_array($key, $this->APS_KEYS)) {
			$this->data["payload"]["aps"][$key] = $value;
		} else if (in_array($key, $this->POLICY_KEYS)) {
			$this->data["policy"][$key] = $value;
		} else {
			if ($key == "payload" || $key == "policy" || $key == "aps") {
				throw new Exception("You don't need to set value for ${key} , just set values for the sub keys in it.");
			} else {
				throw new Exception("Unknown key: ${key}");
			}
		}
	}

	// Set extra key/value for Android notification
	function setCustomizedField($extra) {
            if($extra){
                if(is_array($extra)){
                    foreach ($extra as $key => $ext) {
                        if (!is_string($key))
                                throw new Exception("key should be a string!");
                        $this->data["payload"][$key] = $ext;
                    }
                }
            }
	}
}