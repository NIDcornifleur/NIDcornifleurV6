<?php
   // NIDcornifleur v6 (19 déc. 2026) : état RÉEL des lumières, lu sur la puce I2C 0x70 (registre 0x00).
   // led_ir_full.sh y met 0xa5 (IR), blanches_max.sh 0x5a (blanches), led_all_off.sh 0x00 (éteint).
   // Lecture seulement ; permis en mode terrain (la page s'en sert pour colorer les boutons).
   header('Content-Type: application/json; charset=utf-8');
   header('Cache-Control: no-store');
   $sortie = trim((string)shell_exec('/usr/sbin/i2cget -y 1 0x70 0x00 2>/dev/null'));
   if (!preg_match('/^0x[0-9a-fA-F]{2}$/', $sortie)) {
      echo json_encode(array('ok' => false));
      exit;
   }
   $v = hexdec($sortie);
   echo json_encode(array('ok' => true, 'ir' => ($v & 0xa5) != 0, 'blanches' => ($v & 0x5a) != 0));
?>
