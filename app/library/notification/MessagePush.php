<?php

/**
 * 友盟推送
 * @author whee
 */


require_once(dirname(__FILE__) . '/' . 'android/AndroidBroadcast.php');
require_once(dirname(__FILE__) . '/' . 'android/AndroidFilecast.php');
require_once(dirname(__FILE__) . '/' . 'android/AndroidGroupcast.php');
require_once(dirname(__FILE__) . '/' . 'android/AndroidUnicast.php');
require_once(dirname(__FILE__) . '/' . 'android/AndroidCustomizedcast.php');
require_once(dirname(__FILE__) . '/' . 'ios/IOSBroadcast.php');
require_once(dirname(__FILE__) . '/' . 'ios/IOSFilecast.php');
require_once(dirname(__FILE__) . '/' . 'ios/IOSGroupcast.php');
require_once(dirname(__FILE__) . '/' . 'ios/IOSUnicast.php');
require_once(dirname(__FILE__) . '/' . 'ios/IOSCustomizedcast.php');


class MessagePush {
	

        /**
         * 广播(broadcast): 向安装该App的所有设备发送消息。
         */
	function sendAndroidBroadcast($ticker, $title, $text, $desc, $action, $extra = NULL) {
		try {
			$brocast = new AndroidBroadcast();
			$brocast->setPredefinedKeyValue("ticker",           $ticker);
			$brocast->setPredefinedKeyValue("title",            $title);
			$brocast->setPredefinedKeyValue("text",             $text);
			$brocast->setPredefinedKeyValue("after_open",       $action);
                        $brocast->setPredefinedKeyValue("description",       $desc);
			// Set 'production_mode' to 'false' if it's a test device. 
			// For how to register a test device, please see the developer doc.
//			$brocast->setPredefinedKeyValue("production_mode", "true");
			// [optional]Set extra fields
                        $brocast->setExtraField($extra);
			$brocast->send();
		} catch (Exception $e) {
			throw new \Exception(__CLASS__." Caught exception: " . $e->getMessage());
		}
	}

        /**
         * 单播(unicast): 向指定的设备发送消息，包括向单个device_token或者单个alias发消息。
         */
	function sendAndroidUnicast() {
		try {
			$unicast = new AndroidUnicast();
			$unicast->setAppMasterSecret($this->appMasterSecret);
			$unicast->setPredefinedKeyValue("appkey",           $this->appkey);
			$unicast->setPredefinedKeyValue("timestamp",        $this->timestamp);
			// Set your device tokens here
			$unicast->setPredefinedKeyValue("device_tokens",    "xx"); 
			$unicast->setPredefinedKeyValue("ticker",           "Android unicast ticker");
			$unicast->setPredefinedKeyValue("title",            "Android unicast title");
			$unicast->setPredefinedKeyValue("text",             "Android unicast text");
			$unicast->setPredefinedKeyValue("after_open",       "go_app");
			// Set 'production_mode' to 'false' if it's a test device. 
			// For how to register a test device, please see the developer doc.
			$unicast->setPredefinedKeyValue("production_mode", "true");
			// Set extra fields
			$unicast->setExtraField("test", "helloworld");
			$unicast->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}

        /**
         * 文件播(filecast): 开发者将批量的device_token或者alias存放到文件, 通过文件ID进行消息发送。
         */
	function sendAndroidFilecast() {
		try {
			$filecast = new AndroidFilecast();
			$filecast->setAppMasterSecret($this->appMasterSecret);
			$filecast->setPredefinedKeyValue("appkey",           $this->appkey);
			$filecast->setPredefinedKeyValue("timestamp",        $this->timestamp);
			$filecast->setPredefinedKeyValue("ticker",           "Android filecast ticker");
			$filecast->setPredefinedKeyValue("title",            "Android filecast title");
			$filecast->setPredefinedKeyValue("text",             "Android filecast text");
			$filecast->setPredefinedKeyValue("after_open",       "go_app");  //go to app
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
			$this->setPredefinedKeyValue("production_mode", "true");
			$this->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}

        /**
         * 自定义播(customizedcast): 开发者通过自有的alias进行推送, 可以针对单个或者一批alias进行推送，
         * 也可以将alias存放到文件进行发送。
         */
	function sendAndroidCustomizedcast() {
		try {
			$customizedcast = new AndroidCustomizedcast();
			$customizedcast->setAppMasterSecret($this->appMasterSecret);
			$customizedcast->setPredefinedKeyValue("appkey",           $this->appkey);
			$customizedcast->setPredefinedKeyValue("timestamp",        $this->timestamp);
			// Set your alias here, and use comma to split them if there are multiple alias.
			// And if you have many alias, you can also upload a file containing these alias, then 
			// use file_id to send customized notification.
			$customizedcast->setPredefinedKeyValue("alias",            "xx");
			// Set your alias_type here
			$customizedcast->setPredefinedKeyValue("alias_type",       "xx");
			$customizedcast->setPredefinedKeyValue("ticker",           "Android customizedcast ticker");
			$customizedcast->setPredefinedKeyValue("title",            "Android customizedcast title");
			$customizedcast->setPredefinedKeyValue("text",             "Android customizedcast text");
			$customizedcast->setPredefinedKeyValue("after_open",       "go_app");
			$customizedcast->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}

        /**
         * 广播(broadcast): 向安装该App的所有设备发送消息。
         */
	function sendIOSBroadcast($ticker, $title, $text, $desc, $action, $extra = NULL) {
		try {
			$brocast = new IOSBroadcast();

			$brocast->setPredefinedKeyValue("alert", $ticker);
			$brocast->setPredefinedKeyValue("badge", 0);
			$brocast->setPredefinedKeyValue("sound", "chime");
			// Set 'production_mode' to 'true' if your app is under production mode
			// Set customized fields
			$brocast->setCustomizedField($extra);
			$brocast->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}

        /**
         * 单播(unicast): 向指定的设备发送消息，包括向单个device_token或者单个alias发消息。
         */
	function sendIOSUnicast() {
		try {
			$unicast = new IOSUnicast();
			$unicast->setAppMasterSecret($this->appMasterSecret);
			$unicast->setPredefinedKeyValue("appkey",           $this->appkey);
			$unicast->setPredefinedKeyValue("timestamp",        $this->timestamp);
			// Set your device tokens here
			$unicast->setPredefinedKeyValue("device_tokens",    "xx"); 
			$unicast->setPredefinedKeyValue("alert", "IOS 单播测试");
			$unicast->setPredefinedKeyValue("badge", 0);
			$unicast->setPredefinedKeyValue("sound", "chime");
			// Set 'production_mode' to 'true' if your app is under production mode
			$unicast->setPredefinedKeyValue("production_mode", "false");
			// Set customized fields
			$unicast->setCustomizedField("test", "helloworld");
			$unicast->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}

        /**
         * 文件播(filecast): 开发者将批量的device_token或者alias存放到文件, 通过文件ID进行消息发送。
         */
	function sendIOSFilecast() {
		try {
			$filecast = new IOSFilecast();
			$filecast->setAppMasterSecret($this->appMasterSecret);
			$filecast->setPredefinedKeyValue("appkey",           $this->appkey);
			$filecast->setPredefinedKeyValue("timestamp",        $this->timestamp);

			$filecast->setPredefinedKeyValue("alert", "IOS 文件播测试");
			$filecast->setPredefinedKeyValue("badge", 0);
			$filecast->setPredefinedKeyValue("sound", "chime");
			// Set 'production_mode' to 'true' if your app is under production mode
			$filecast->setPredefinedKeyValue("production_mode", "false");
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
					  
			$groupcast = new IOSGroupcast();
			$groupcast->setAppMasterSecret($this->appMasterSecret);
			$groupcast->setPredefinedKeyValue("appkey",           $this->appkey);
			$groupcast->setPredefinedKeyValue("timestamp",        $this->timestamp);
			// Set the filter condition
			$groupcast->setPredefinedKeyValue("filter",           $filter);
			$groupcast->setPredefinedKeyValue("alert", "IOS 组播测试");
			$groupcast->setPredefinedKeyValue("badge", 0);
			$groupcast->setPredefinedKeyValue("sound", "chime");
			// Set 'production_mode' to 'true' if your app is under production mode
			$groupcast->setPredefinedKeyValue("production_mode", "false");
			$groupcast->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}

        /**
         * 自定义播(customizedcast): 开发者通过自有的alias进行推送, 可以针对单个或者一批alias进行推送，
         * 也可以将alias存放到文件进行发送。
         */
	function sendIOSCustomizedcast() {
		try {
			$customizedcast = new IOSCustomizedcast();
			$customizedcast->setAppMasterSecret($this->appMasterSecret);
			$customizedcast->setPredefinedKeyValue("appkey",           $this->appkey);
			$customizedcast->setPredefinedKeyValue("timestamp",        $this->timestamp);

			// Set your alias here, and use comma to split them if there are multiple alias.
			// And if you have many alias, you can also upload a file containing these alias, then 
			// use file_id to send customized notification.
			$customizedcast->setPredefinedKeyValue("alias", "xx");
			// Set your alias_type here
			$customizedcast->setPredefinedKeyValue("alias_type", "xx");
			$customizedcast->setPredefinedKeyValue("alert", "IOS 个性化测试");
			$customizedcast->setPredefinedKeyValue("badge", 0);
			$customizedcast->setPredefinedKeyValue("sound", "chime");
			// Set 'production_mode' to 'true' if your app is under production mode
			$customizedcast->setPredefinedKeyValue("production_mode", "false");
			$customizedcast->send();
		} catch (Exception $e) {
			throw new \Exception("Caught exception: " . $e->getMessage());
		}
	}
}
