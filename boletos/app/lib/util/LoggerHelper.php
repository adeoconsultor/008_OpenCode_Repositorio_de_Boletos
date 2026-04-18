<?php

namespace Util;

class LoggerHelper
{
    public static function debug($mensagem)
    {
        // Caminho absoluto para o log dentro do projeto
        $arquivo = __DIR__ . '/../../../logs/debug.log';

        // Força o PHP a gravar o error_log nesse arquivo (opcional, útil na Locaweb)
        ini_set('log_errors', 1);
        ini_set('error_log', $arquivo);

        // Cria pasta logs se não existir
        $pasta = dirname($arquivo);
        if (!is_dir($pasta)) {
            mkdir($pasta, 0777, true);
        }

        // Testa se pode gravar
        if (!is_writable($pasta)) {
            error_log("❌ LoggerHelper: Sem permissão para gravar em {$pasta}");
            return;
        }

        $linha = "[DEBUG " . date('Y-m-d H:i:s') . "] " . $mensagem . "\n";

        // Grava tanto com file_put_contents quanto com error_log para garantir que aparece nos dois
        file_put_contents($arquivo, $linha, FILE_APPEND);
        error_log($linha);
    }
}
