@if($errors->any())
<div class="alert alert--error form-error-box" role="alert">
  <x-icon name="circle-alert" class="icon--lg"/>
  <span>Revisa los campos marcados: hay datos que no se pudieron guardar.</span>
</div>
@endif
