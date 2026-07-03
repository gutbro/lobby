<?php // «

$__MT__ = 0;

function microtime_start() : Float {
	global $__MT__;

	return $__MT__ = microtime(true);
}

function microtime_end() : Float {
	global $__MT__;

	return (float)microtime(true) - $__MT__;
}