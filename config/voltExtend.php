<?php
/**
 * 加载扩展，本质上只是增加一个符号，真正的处理类是VoltExtend.php
 * @var [type]
 */
$compiler = $volt->getCompiler();
$compiler->addFilter('dateFormat', function($resolvedArgs, $exprArgs){
    return '\VoltExtend::dateFormat('.$resolvedArgs.')';
});
$compiler->addFilter('getReadable', function($resolvedArgs, $exprArgs){
    return '\Time::getReadable(strtotime('.$resolvedArgs.'))';
});
$compiler->addFunction('pop', 'array_pop');
$compiler->addFunction('count', 'count');
$compiler->addFunction('date', 'date');
$compiler->addFunction('str_replace', 'str_replace');
?>