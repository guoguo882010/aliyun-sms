<?php

namespace RSHDSDK\ALiYunSMS;

use Exception;

class ALiYunKey
{
    /**
     * @var array
     */
    protected $key;

    /**
     * @param array $config
     * @throws Exception
     */
    public function __construct(array $config)
    {
        if (empty($config)) {
            throw new Exception('配置文件不能为空');
        }

        $accessKeyId = $config['accessKeyId'] ?? '';
        $accessKeySecret = $config['accessKeySecret'] ?? '';
        $signName = $config['signName'] ?? '';

        if (empty($accessKeyId) || empty($accessKeySecret)) {
            throw new Exception('key 和 secret 不能为空');
        }

        if (empty($signName)) {
            throw new Exception('短信签名不能为空');
        }

        $this->key = $config;
    }

    public function getSignName()
    {
        return $this->key['signName'] ?? '';
    }

    public function getAccessKeyId()
    {
        return $this->key['accessKeyId'] ?? '';
    }

    public function getAccessKeySecret()
    {
        return $this->key['accessKeySecret'] ?? '';
    }
}