<?php

namespace RSHDSDK\ALiYunSMS;

use Exception;

class ALiYunSMS
{
    /**
     * @var string
     */
    protected $target = "https://dysmsapi.aliyuncs.com/?";

    /**
     * @var ALiYunKey
     */
    protected $accessKey;

    /**
     * @param array $config
     * @throws Exception
     */
    public function __construct(array $config)
    {
        $this->accessKey = new ALiYunKey($config);
    }

    /**
     * @param array $template_param
     * @return string
     */
    protected function getParam(array $template_param)
    {
        if (empty($template_param)) {
            return '';
        }

        $json = json_encode($template_param, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        if (!$json) {
            return '';
        }

        return $json;
    }

    /**
     * @param string $tel
     * @param string $template_id
     * @param array $template_param 需要转换为json字符串提交
     * @return array|mixed
     * @throws Exception
     */
    public function send($tel, string $template_id, array $template_param = [])
    {
        if (empty($tel)) {
            throw new Exception('电话号码不能为空');
        }

        if (empty($template_id)) {
            throw new Exception('模版id不能为空');
        }

        date_default_timezone_set("GMT");

        $data = array(
            'AccessKeyId'      => $this->accessKey->getAccessKeyId(),
            'Action'           => 'SendSms',
            'Format'           => 'XML',
            'PhoneNumbers'     => $tel,
            'RegionId'         => 'cn-hangzhou',
            'SignName'         => $this->accessKey->getSignName(),
            'SignatureMethod'  => 'HMAC-SHA1',
            'SignatureNonce'   => \time(),
            'SignatureVersion' => '1.0',
            'TemplateCode'     => $template_id,
            'TemplateParam'    => $this->getParam($template_param),
            'Timestamp'        => date('Y-m-d\TH:i:s\Z'),
            'Version'          => '2017-05-25',
        );

        $data['Signature'] = $this->computeSignature($data);
        // 发送请求
        $result = $this->xmlToArray($this->httpsRequest($this->target . http_build_query($data)));

        if (isset($result['SendSmsResponse'])) {
            $result = $result['SendSmsResponse'];

        } elseif (isset($result['Error'])) {
            $result = $result['Error'];
        }

        if ($result['Code'] != 'OK') {
            throw new Exception("code:" . $result['Code'] . ';message:' . $result['Message']);
        }

        return $result;
    }

    protected function httpsRequest($url)
    {
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, FALSE);
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, FALSE);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        $data = curl_exec($curl);
        if (curl_errno($curl)) {
            return 'ERROR ' . curl_error($curl);
        }
        curl_close($curl);
        return $data;
    }

    protected function xmlToArray($xml)
    {
        $reg = "/<(\w+)[^>]*>([\\x00-\\xFF]*)<\\/\\1>/";
        if (preg_match_all($reg, $xml, $matches)) {
            $count = count($matches[0]);
            for ($i = 0; $i < $count; $i++) {
                $subxml = $matches[2][$i];
                $key = $matches[1][$i];
                if (preg_match($reg, $subxml)) {
                    $arr[$key] = $this->xmlToArray($subxml);
                } else {
                    $arr[$key] = $subxml;
                }
            }
        }
        return $arr ?? [];
    }

    protected function percentEncode($str)
    {
        // 使用urlencode编码后，将"+","*","%7E"做替换即满足ECS API规定的编码规范
        $res = urlencode($str);
        $res = preg_replace('/\+/', '%20', $res);
        $res = preg_replace('/\*/', '%2A', $res);
        $res = preg_replace('/%7E/', '~', $res);
        return $res;
    }

    protected function computeSignature($parameters)
    {
        // 将参数Key按字典顺序排序
        ksort($parameters);
        // 生成规范化请求字符串
        $canonicalizedQueryString = '';
        foreach ($parameters as $key => $value) {
            $canonicalizedQueryString .= '&' . $this->percentEncode($key)
                . '=' . $this->percentEncode($value);
        }

        // 生成用于计算签名的字符串 stringToSign
        $stringToSign = 'GET&%2F&' . $this->percentencode(substr($canonicalizedQueryString, 1));

        //echo "<br>".$stringToSign."<br>";
        // 计算签名，注意accessKeySecret后面要加上字符'&'
        $signature = base64_encode(hash_hmac('sha1', $stringToSign, $this->accessKey->getAccessKeySecret() . '&', true));
        return $signature;
    }
}