@php
$welcomeSettings = app(\Pterodactyl\Contracts\Repository\SettingsRepositoryInterface::class);
$welcomeDismissal = $welcomeSettings->get('blueprint::flags:introduction_dismissed', '0');
$welcomeDismissed = in_array($welcomeDismissal, ['1', 1, true, 'b:1;', 'i:1;', 's:1:"1";'], true);
@endphp
@section('blueprint.introduction')
@if(!$welcomeDismissed)
<div class="modal fade" id="blueprintIntroductionModal" tabindex="-1" role="dialog" aria-labelledby="raptorBlueprintWelcomeTitle">
 <div class="modal-dialog" role="document" style="max-width:560px;width:calc(100% - 30px);margin:8vh auto;">
  <div class="modal-content" style="overflow:hidden;background:#182132;border:1px solid #45516a;border-radius:16px;max-height:84vh;overflow-y:auto;">
   <form action="{{ url('/admin/extensions/blueprint') }}" method="POST">
    @csrf
    <input type="hidden" name="_method" value="PATCH">
    <input type="hidden" name="flags:introduction_dismissed" value="1">
    <div class="modal-header" style="padding:24px;background:linear-gradient(120deg,#382c50,#1b3c4b);">
     <img src="/raptor/blueprint-emblem.jpg" width="64" height="64" alt="Blueprint Framework logo" style="width:64px;height:64px;object-fit:contain;border-radius:12px;margin-bottom:14px;" onerror="this.style.display='none'">
     <h3 class="modal-title" id="raptorBlueprintWelcomeTitle" style="color:#fff;">Blueprint is ready in Raptor</h3>
    </div>
    <div class="modal-body" style="padding:24px;color:#e9ecf7;">
     <p>Manage Blueprint extensions from your panel. The framework is already integrated, so you do not need to install it separately.</p>
     <div style="background:#253249;border-left:3px solid #b49aff;border-radius:8px;padding:15px;margin:18px 0;">
      <strong>Credit to Blueprint Framework</strong>
      <p style="margin:8px 0 0;">Created by Emma (<a href="https://prpl.wtf/" target="_blank" rel="noopener noreferrer">prpl.wtf</a>) and the Blueprint contributors. Blueprint is an independent project, not owned or created by Raptor Panel.</p>
      <p style="margin:10px 0 0;"><a href="https://blueprint.zip/" target="_blank" rel="noopener noreferrer">Official Blueprint website</a> · <a href="https://discord.com/servers/blueprint-1063548024825057451" target="_blank" rel="noopener noreferrer">Blueprint community</a></p>
     </div>
     <p class="small">Read Blueprint’s <a href="https://blueprint.zip/legal/privacy#self-hosted-instance-telemetry" target="_blank" rel="noopener noreferrer">privacy policy</a>. Anonymized telemetry can be disabled in Blueprint settings. This update does not change that setting.</p>
     <p class="small" style="color:#b8c5dc;">Continue once to dismiss this welcome for the panel. It will stay dismissed across browsers and future logins.</p>
    </div>
    <div class="modal-footer" style="padding:16px 24px;">
     <button type="submit" class="btn btn-primary" style="border-radius:8px;">Continue to extensions</button>
    </div>
   </form>
  </div>
 </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
 $('#blueprintIntroductionModal').modal({keyboard:false,backdrop:'static',show:true});
});
</script>
@endif
@endsection
