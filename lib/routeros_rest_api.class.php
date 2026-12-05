<?php
/*****************************
 *
 * RouterOS REST API class for Mikhmon
 * Works over HTTP/HTTPS JSON endpoint (/rest)
 * Compatible with RouterOS v7.x+
 *
 ******************************/

class RouterosRestAPI {
    public $debug = false;
    public $connected = false;
    public $port = 443;
    public $ssl = true;
    public $timeout = 5;
    
    private $ip;
    private $login;
    private $password;

    public function connect($ip, $login, $password) {
        $this->ip = $ip;
        $this->login = $login;
        $this->password = $password;
        
        // Test connection by checking system resource
        $res = $this->request('GET', '/rest/system/resource', null, 2);
        if (is_array($res) && !isset($res['__error'])) {
            $this->connected = true;
            return true;
        }
        return false;
    }

    public function disconnect() {
        $this->connected = false;
    }

    /**
     * Binary-API style write()/read() compatibility (used by the report pages).
     * Words are buffered until the end of a sentence ($param2 === true), then the
     * sentence is translated to comm(): "/menu/cmd", "?prop=value" / "?=prop=value"
     * (query) and "=prop=value" (attribute). read() returns that result.
     */
    private $pendingWords = array();
    private $lastResult = array();

    public function write($command, $param2 = true) {
        $this->pendingWords[] = (string)$command;
        if ($param2 === true) {
            $words = $this->pendingWords;
            $this->pendingWords = array();
            $cmd = array_shift($words);
            $args = array();
            foreach ($words as $w) {
                if (strncmp($w, '?=', 2) === 0) {
                    $prefix = '?';
                    $kv = substr($w, 2);
                } elseif ($w !== '' && $w[0] === '?') {
                    $prefix = '?';
                    $kv = substr($w, 1);
                } elseif ($w !== '' && $w[0] === '=') {
                    $prefix = '';
                    $kv = substr($w, 1);
                } else {
                    continue;
                }
                $pos = strpos($kv, '=');
                $key = $pos === false ? $kv : substr($kv, 0, $pos);
                $args[$prefix . $key] = $pos === false ? '' : substr($kv, $pos + 1);
            }
            $this->lastResult = $this->comm($cmd, $args);
        }
        return true;
    }

    public function read($parse = true) {
        $result = $this->lastResult;
        $this->lastResult = array();
        return $result;
    }

    /**
     * Map a RouterOS API-style command to the REST API (RouterOS v7.1+).
     *   print  -> GET    /rest/<menu>[?prop=value]   (".id" filter -> GET /rest/<menu>/<id>)
     *   add    -> PUT    /rest/<menu>                (returns the new ".id", like the binary API)
     *   set    -> PATCH  /rest/<menu>/<id>
     *   remove -> DELETE /rest/<menu>/<id>
     *   other  -> POST   /rest/<menu>/<command>      (reset-counters, monitor-traffic, reboot, ...)
     * Errors are returned as array('!trap' => array(array('message' => ...))) like the binary API.
     */
    public function comm($com, $arr = array()) {
        $com = trim($com, '/');
        $parts = explode('/', $com);
        $action = end($parts);

        if (in_array($action, array('print', 'add', 'set', 'remove'), true)) {
            array_pop($parts);
        } else {
            $action = 'command';
        }
        $basePath = '/rest/' . implode('/', $parts);

        // API arguments: "?prop" = query filter, "=prop" or "prop" = attribute.
        // Keep the leading "." of ".id" / ".proplist" (they are real property names).
        $params = array();
        if (is_array($arr)) {
            foreach ($arr as $k => $v) {
                $params[ltrim((string)$k, '?=')] = $v;
            }
        }
        $id = null;
        if (array_key_exists('.id', $params)) {
            $id = (string)$params['.id'];
        } elseif (array_key_exists('numbers', $params)) {
            $id = (string)$params['numbers'];
        }

        switch ($action) {
            case 'print':
                $countOnly = array_key_exists('count-only', $params);
                unset($params['count-only']);
                if ($id !== null) {
                    if ($id === '') {
                        return $countOnly ? 0 : array();
                    }
                    unset($params['.id'], $params['numbers']);
                    $response = $this->request('GET', $basePath . '/' . rawurlencode($id));
                    $response = is_array($response) && !isset($response['__error']) ? array($response) : array();
                } else {
                    $query = array();
                    foreach ($params as $k => $v) {
                        $query[] = rawurlencode($k) . '=' . rawurlencode((string)$v);
                    }
                    $response = $this->request('GET', $basePath . ($query ? '?' . implode('&', $query) : ''));
                    if (!is_array($response) || isset($response['__error'])) {
                        $response = array();
                    } elseif (!empty($response) && !isset($response[0])) {
                        $response = array($response);
                    }
                }
                return $countOnly ? (string)count($response) : $response;

            case 'add':
                $response = $this->request('PUT', $basePath, $params);
                if (is_array($response) && isset($response['__error'])) {
                    return $this->trap($response);
                }
                return (is_array($response) && isset($response['.id'])) ? $response['.id'] : array();

            case 'set':
                if ($id === null) {
                    // Singleton menu without items (e.g. /ip/proxy, /system/identity)
                    $response = $this->request('POST', $basePath . '/set', $params);
                    return (is_array($response) && isset($response['__error'])) ? $this->trap($response) : array();
                }
                // fall through
            case 'remove':
                if ($id === null || $id === '') {
                    // Nothing to change (e.g. the item was not found by a previous print)
                    return array();
                }
                unset($params['.id'], $params['numbers']);
                $path = $basePath . '/' . rawurlencode($id);
                $response = ($action === 'set')
                    ? $this->request('PATCH', $path, $params)
                    : $this->request('DELETE', $path);
                if (is_array($response) && isset($response['__error'])) {
                    return $this->trap($response);
                }
                return array();

            default:
                $response = $this->request('POST', $basePath, $params);
                if (is_array($response) && isset($response['__error'])) {
                    return $this->trap($response);
                }
                if (is_array($response) && !empty($response) && !isset($response[0])) {
                    $response = array($response);
                }
                return is_array($response) ? $response : array();
        }
    }

    private function trap($error) {
        $msg = $error['detail'] ?? ($error['message'] ?? 'REST API error');
        return array('!trap' => array(array('message' => (string)$msg)));
    }

    private function request($method, $path, $body = null, $customTimeout = null) {
        $protocol = $this->ssl ? 'https' : 'http';
        // "host:port" (binary-API style) -> use only the host; the REST port is configured separately
        $host = $this->ip;
        if (substr_count($host, ':') === 1) {
            $host = explode(':', $host)[0];
        }
        $url = $protocol . '://' . $host . ':' . $this->port . $path;

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT, $customTimeout !== null ? $customTimeout : $this->timeout);
        
        // Trust self-signed certificates
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);

        // HTTP Basic Auth
        curl_setopt($ch, CURLOPT_USERPWD, $this->login . ':' . $this->password);

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json'
        ];

        if ($body !== null && ($method === 'POST' || $method === 'PATCH' || $method === 'PUT')) {
            $jsonBody = json_encode(empty($body) ? new stdClass() : $body);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonBody);
            $headers[] = 'Content-Length: ' . strlen($jsonBody);
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($err) {
            return false;
        }

        if ($httpCode >= 200 && $httpCode < 300) {
            if ($response === '' || $response === null) {
                return array();
            }
            $decoded = json_decode($response, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
            return $response;
        }

        if ($httpCode >= 400) {
            $decoded = json_decode((string)$response, true);
            $error = is_array($decoded) ? $decoded : array('message' => 'HTTP ' . $httpCode);
            $error['__error'] = $httpCode;
            return $error;
        }

        return false;
    }
}
