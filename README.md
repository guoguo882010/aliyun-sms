# 阿里云 发送短信

**安装**

```shell
composer require guoguo882010/aliyun-sms
```

**使用**

```php
$config = [
            'accessKeyId'     => 'xxxxxxx',
            'accessKeySecret' => 'dddddd',
            'signName'        => '短信签名',
        ];

$sms = new \RSHDSDK\ALiYunSMS\ALiYunSMS($config);

//手机号
$tel = '13333333333';

//阿里云短信模版id
$smsId = 'SMS_411111';

//如果短信没有参数，可以不传
$param = [
    'name' => '名字',
    'age' => '12'
];

//发送短信
$sms->send($tel,$smsId,$param);
```