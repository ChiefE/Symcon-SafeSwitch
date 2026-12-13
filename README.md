# Symcon-SafeSwitch
IP-Symcon module for switching MQTT devices with optional switch-off protection and confirmed status feedback.

SafeSwitch 1.0
PHP-Modul für IP-Symcon 9.1. Command Boolean, Status String (ON/OFF).
Installation
Den Inhalt dieses Verzeichnisses in ein eigenes Git-Repository übernehmen (library.json im Repository-Stamm). In der Symcon-Verwaltungskonsole unter Module Control das Repository hinzufügen. Alternativ bei lokaler Modulinstallation das Verzeichnis in den Modulordner der eigenen Symcon-Installation übernehmen, sofern diese Installationsart unterstützt wird. Danach eine Instanz SafeSwitch anlegen.
Konfiguration
Command- und Status-Variablen auswählen, nicht die MQTT-Instanzen. Command benötigt eine funktionierende Variablenaktion. Statuswerte exakt einstellen. Freigabedauer standardmäßig 2 Sekunden. Optional Ausschaltsperre-Variable anlegen. Bei 0 Sekunden oder fehlender Freigabevariable ist die Sperre deaktiviert. Die Freigabevariable ist true während der Freigabe, sonst false. Bei 0 Sekunden kann sie über die Checkbox entfernt werden.

Nur die Modulvariablen in die Visu übernehmen. Alte Skripte/Ereignisse für die bisherige Visu-Steuervariable werden nicht benötigt. Ausschalten über andere Wege bleibt möglich. Status wird aus der MQTT-Statusvariable übernommen; beim Start wird deren gespeicherter Wert verwendet (keine Garantie für Aktualität). Keine Rückmeldung bedeutet keine Änderung der Schaltvariable.
Test
1. Einschalten ohne Freigabe: Command true; Status ON aktualisiert Schaltvariable.
2. Ausschalten ohne Freigabe: kein Command.
3. Freigabe aktivieren, innerhalb 2 Sekunden ausschalten: Command false, Freigabe zurückgesetzt.
4. Freigabe ablaufen lassen: Ausschalten gesperrt.
5. Gerätetaster: Status folgt ON/OFF.
6. Freigabedauer 0 bzw. Checkbox aus: normales EIN/AUS.
7. Neustart: Freigabe zurückgesetzt.
PHP-Syntax geprüft; keine echte Symcon-Laufzeitprüfung. Vor produktivem Einsatz testen. Keine sicherheitsgerichtete Verriegelung.
