<?php

namespace App\Utils;

class AgoraTokenBuilder
{
    const ROLE_PUBLISHER = 1;
    const ROLE_SUBSCRIBER = 2;

    public static function buildTokenWithUid(
        string $appId,
        string $appCertificate,
        string $channelName,
        int $uid,
        int $role,
        int $privilegeExpiredTs
    ): string {
        return self::buildTokenWithAccount($appId, $appCertificate, $channelName, (string)$uid, $role, $privilegeExpiredTs);
    }

    public static function buildTokenWithAccount(
        string $appId,
        string $appCertificate,
        string $channelName,
        string $account,
        int $role,
        int $privilegeExpiredTs
    ): string {
        $token = new AccessToken($appId, $appCertificate, $channelName, $account);
        $Privileges = [
            'kJoinChannel' => 1,
            'kPublishAudioStream' => 2,
            'kPublishVideoStream' => 3,
            'kPublishDataStream' => 4,
        ];
        $token->addPrivilege($Privileges['kJoinChannel'], $privilegeExpiredTs);
        if ($role == self::ROLE_PUBLISHER) {
            $token->addPrivilege($Privileges['kPublishAudioStream'], $privilegeExpiredTs);
            $token->addPrivilege($Privileges['kPublishVideoStream'], $privilegeExpiredTs);
            $token->addPrivilege($Privileges['kPublishDataStream'], $privilegeExpiredTs);
        }
        return $token->build();
    }
}

class AccessToken
{
    public $appId;
    public $appCertificate;
    public $channelName;
    public $uid;
    public $message;

    public function __construct(string $appId, string $appCertificate, string $channelName, string $uid)
    {
        $this->appId = $appId;
        $this->appCertificate = $appCertificate;
        $this->channelName = $channelName;
        $this->uid = $uid;
        $this->message = [
            'salt' => rand(1, 99999999),
            'ts' => time() + 24 * 3600,
            'privileges' => [],
        ];
    }

    public function addPrivilege(int $privilege, int $expireTimestamp): void
    {
        $this->message['privileges'][$privilege] = $expireTimestamp;
    }

    public function build(): string
    {
        $msg = $this->packMessage();
        $sign = hash_hmac('sha256', $this->appId . $this->channelName . $this->uid . $msg, $this->appCertificate, true);
        $crc_channel = crc32($this->channelName) & 0xffffffff;
        $crc_uid = crc32($this->uid) & 0xffffffff;
        $content = $this->packContent($sign, $crc_channel, $crc_uid, $msg);
        return '006' . $this->appId . base64_encode($content);
    }

    private function packMessage(): string
    {
        $buf = pack('V', $this->message['salt']);
        $buf .= pack('V', $this->message['ts']);
        $buf .= pack('v', count($this->message['privileges']));
        foreach ($this->message['privileges'] as $k => $v) {
            $buf .= pack('v', $k);
            $buf .= pack('V', $v);
        }
        return $buf;
    }

    private function packContent(string $sign, int $crcChannel, int $crcUid, string $msg): string
    {
        $buf = $this->packString($sign);
        $buf .= pack('V', $crcChannel);
        $buf .= pack('V', $crcUid);
        $buf .= $this->packString($msg);
        return $buf;
    }

    private function packString(string $str): string
    {
        return pack('v', strlen($str)) . $str;
    }
}
