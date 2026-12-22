# Github API

GitHub OAuth 相关接口实现，基于 [siganushka/api-factory](https://github.com/siganushka/api-factory) 抽象层，可快速实现 GitHub 授权登录。

### 安装

```bash
$ composer require siganushka/github-api
```

### 配置项

| 配置项          | 说明                              |
| --------------- | --------------------------------- |
| `client_id`     | OAuth App 的 Client ID            |
| `client_secret` | OAuth App 的 Client Secret        |

### 使用

具体使用参考 `./example` 示例目录，运行示例前请复制 `_config.php.dist` 文件为 `_config.php` 并修改相关参数。

| 文件                | 功能                          |
| ------------------- | ----------------------------- |
| example/client.php  | OAuth 授权登录（获取用户令牌） |

授权流程（`example/client.php`）：

1. 未携带 `code` 时，调用 `Client::getRedirectUrl()` 生成 GitHub 授权地址并跳转
2. 回调携带 `code` 时，调用 `Client::getAccessToken()` 换取用户访问令牌
3. 使用令牌调用 `Client::getUser()` 获取用户信息

```php
use Siganushka\ApiFactory\Github\ConfigurationExtension;
use Siganushka\ApiFactory\Github\OAuth\Client;

$client = new Client();
$client->extend(new ConfigurationExtension([
    'client_id' => 'your_client_id',
    'client_secret' => 'your_client_secret',
]));

// 生成授权地址
$redirectUrl = $client->getRedirectUrl(['redirect_uri' => 'https://example.com/oauth/callback']);

// 换取访问令牌
$accessToken = $client->getAccessToken(['code' => $_GET['code']]);

// 获取用户信息
$user = $client->getUser(['access_token' => $accessToken['access_token']]);
```

### 框架集成

`Symfony` 项目已集成至 [siganushka/api-factory-bundle](https://github.com/siganushka/api-factory-bundle)，将以服务的形式使用。

```bash
$ composer require siganushka/github-api siganushka/api-factory-bundle
```

```yaml
# config/packages/siganushka_api_factory.yaml

siganushka_api_factory:
    github:
        client_id: your_client_id
        client_secret: your_client_secret
```

查看所有服务

```bash
$ php bin/console debug:container Siganushka\\ApiFactory\\Github
```
