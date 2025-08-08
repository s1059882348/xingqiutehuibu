<?php
/*
错误码首位数字含义
2：登录相关
5：评论相关
 */
const ERROR_BADWORD = 500;//含有不允许发布的词语
const ERROR_BLACKLIST = 501;//被后台拉入黑名单
const ERROR_NOTLOGIN = 200;//未登录