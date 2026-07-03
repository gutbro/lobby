<?php // «

function ººº(...$a){
	foreach($a as &$b) if(is_object($b)) $b = debug_object($b);
	\RENDER::json(count($a) == 1 ? $a[0] : $a, 200);
}

function ªªª(...$a){
	foreach($a as &$b) if(is_object($b)) $b = debug_object($b);
	\RENDER::json(count($a) == 1 ? $a[0] : $a, 400);
}

function stop(){
	\STOP::$it = true;
}

function here(...$a){
	\STOP::$it && ªªª(count($a) == 1 ? $a[0] : $a);
}

function there($var){
	if(\STOP::$it) return $var;
}

function debug_object($obj){
	$ref = new ReflectionClass($obj);

	$props = [];
	foreach($ref->getProperties() as $p){
		$p->setAccessible(true);
		$vis = $p->isPublic() ? 'public' : ($p->isProtected() ? 'protected' : 'private');
		$props["{$vis}:{$p->getName()}"] = $p->getValue($obj);
	}

	$methods = [];
	foreach($ref->getMethods() as $m){
		$vis = $m->isPublic() ? 'public' : ($m->isProtected() ? 'protected' : 'private');
		$args = array_map(fn($a)=>'$'.$a->getName(), $m->getParameters());
		$methods["{$vis}:{$m->getName()}"] = '(' . implode(', ', $args) . ')';
	}

	return [
		'class'		=> $ref->getName(),
		'properties'=> $props,
		'methods'	=> $methods
	];
}

