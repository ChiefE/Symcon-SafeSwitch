<?php
class SafeSwitch extends IPSModule
{
    public function Create()
    {
        parent::Create();
        $this->RegisterPropertyInteger('CommandID', 0);
        $this->RegisterPropertyInteger('StatusID', 0);
        $this->RegisterPropertyString('OnValue', 'ON');
        $this->RegisterPropertyString('OffValue', 'OFF');
        $this->RegisterPropertyBoolean('UseLock', true);
        $this->RegisterPropertyInteger('ReleaseSeconds', 2);
        $this->RegisterAttributeInteger('SubscribedStatus', 0);
        $this->RegisterAttributeString('ReleaseUntil', '0');
        $this->RegisterVariableBoolean('Switch', 'Schaltvariable', '~Switch', 10);
        $this->EnableAction('Switch');
        $this->RegisterTimer('ReleaseTimer', 0, 'SAFESW_ExpireRelease($_IPS["TARGET"]);');
        $this->RegisterMessage(0, IPS_KERNELSTARTED);
    }
    public function ApplyChanges()
    {
        parent::ApplyChanges();
        $this->ExpireRelease();
        if ($this->ReadPropertyBoolean('UseLock')) {
            $this->RegisterVariableBoolean('Unlock', 'Ausschaltfreigabe', '~Switch', 20);
            $this->EnableAction('Unlock');
            $this->SetValue('Unlock', false);
        } elseif (@$this->GetIDForIdent('Unlock') > 0) {
            $this->UnregisterVariable('Unlock');
        }
        $old = $this->ReadAttributeInteger('SubscribedStatus');
        if ($old > 0) {
            $this->UnregisterMessage($old, VM_UPDATE);
            $this->UnregisterReference($old);
        }
        $this->WriteAttributeInteger('SubscribedStatus', 0);
        $this->UpdateUnlockVisibility();
        if (IPS_GetKernelRunlevel() != KR_READY) return;
        if (!$this->ValidConfiguration()) {
            $this->SetStatus(200);
            return;
        }
        $id = $this->ReadPropertyInteger('StatusID');
        $this->RegisterMessage($id, VM_UPDATE);
        $this->RegisterReference($id);
        $this->WriteAttributeInteger('SubscribedStatus', $id);
        $this->SyncStatus();
        $this->SetStatus(102);
    }
    private function ValidConfiguration(): bool
    {
        $c = $this->ReadPropertyInteger('CommandID');
        $s = $this->ReadPropertyInteger('StatusID');
        if ($c <= 0 || $s <= 0 || !IPS_VariableExists($c) || !IPS_VariableExists($s)) return false;
        if (IPS_GetParent($c) == $this->InstanceID || IPS_GetParent($s) == $this->InstanceID) return false;
        return IPS_GetVariable($c)['VariableType'] == 0 && IPS_GetVariable($s)['VariableType'] == 3
            && $this->ReadPropertyString('OnValue') !== $this->ReadPropertyString('OffValue')
            && $this->ReadPropertyString('OnValue') !== '' && $this->ReadPropertyString('OffValue') !== '';
    }
    private function LockEnabled(): bool
    {
        return $this->ReadPropertyBoolean('UseLock') && $this->ReadPropertyInteger('ReleaseSeconds') > 0
            && @$this->GetIDForIdent('Unlock') > 0;
    }
    private function IsDeviceOn(): bool
    {
        return $this->ValidConfiguration() && GetValueString($this->ReadPropertyInteger('StatusID')) === $this->ReadPropertyString('OnValue');
    }
    private function UpdateUnlockVisibility()
    {
        $id = @$this->GetIDForIdent('Unlock');
        if ($id <= 0) return;
        $visible = $this->LockEnabled() && $this->IsDeviceOn();
        if (!$visible) $this->ExpireRelease();
        $hidden = !$visible;
        $ids = [$id];
        foreach (IPS_GetLinkList() as $linkID) {
            if (IPS_LinkExists($linkID) && IPS_GetLink($linkID)['TargetID'] == $id) {
                $ids[] = $linkID;
            }
        }
        foreach ($ids as $objectID) {
            if (!IPS_ObjectExists($objectID)) continue;
            $before = (bool) IPS_GetObject($objectID)['ObjectIsHidden'];
            if ($before !== $hidden) {
                IPS_SetHidden($objectID, $hidden);
            }
            $after = (bool) IPS_GetObject($objectID)['ObjectIsHidden'];
            $this->SendDebug('UnlockVisibility', sprintf(
                'Object %d: before=%d, requested=%d, after=%d',
                $objectID, $before, $hidden, $after
            ), 0);
        }
    }
    public function RequestAction($Ident, $Value)
    {
        if (!$this->ValidConfiguration()) throw new Exception('SafeSwitch: Ungültige Konfiguration');
        if ($Ident === 'Unlock') {
            if (!$Value || !$this->LockEnabled() || !$this->IsDeviceOn()) { $this->ExpireRelease(); return; }
            $seconds = min(3600, $this->ReadPropertyInteger('ReleaseSeconds'));
            $this->WriteAttributeString('ReleaseUntil', (string)(microtime(true) + $seconds));
            $this->SetValue('Unlock', true);
            $this->SetTimerInterval('ReleaseTimer', $seconds * 1000);
            return;
        }
        if ($Ident !== 'Switch') throw new Exception('Unbekannte Aktion');
        $target = (bool)$Value;
        if (!$target && $this->LockEnabled()) {
            if (microtime(true) >= (float)$this->ReadAttributeString('ReleaseUntil')) {
                $this->ExpireRelease();
                return;
            }
        }
        $this->ExpireRelease();
        RequestAction($this->ReadPropertyInteger('CommandID'), $target);
    }
    public function ExpireRelease()
    {
        $this->SetTimerInterval('ReleaseTimer', 0);
        $this->WriteAttributeString('ReleaseUntil', '0');
        if (@$this->GetIDForIdent('Unlock') > 0) $this->SetValue('Unlock', false);
    }
    private function SyncStatus()
    {
        if ($this->ValidConfiguration()) {
            $value = GetValueString($this->ReadPropertyInteger('StatusID'));
            if ($value === $this->ReadPropertyString('OnValue')) $this->SetValue('Switch', true);
            elseif ($value === $this->ReadPropertyString('OffValue')) $this->SetValue('Switch', false);
        }
        $this->UpdateUnlockVisibility();
    }
    public function MessageSink($TimeStamp, $SenderID, $Message, $Data)
    {
        if ($Message == IPS_KERNELSTARTED) { $this->ApplyChanges(); return; }
        if ($Message == VM_UPDATE && $SenderID == $this->ReadPropertyInteger('StatusID')) {
            $before = $this->GetValue('Switch');
            $this->SyncStatus();
            if ($before !== $this->GetValue('Switch')) $this->ExpireRelease();
        }
    }
}
