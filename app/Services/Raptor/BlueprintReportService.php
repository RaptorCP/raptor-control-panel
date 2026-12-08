<?php
namespace Pterodactyl\Services\Raptor;
use Symfony\Component\Yaml\Yaml;
final class BlueprintReportService
{
    public function report(): array
    {
        $root=base_path('.blueprint/extensions');$private=$root.'/blueprint/private/db';
        $installed=is_file($private.'/is_installed');
        $version=is_readable($private.'/version')?trim(file_get_contents($private.'/version')):'';
        if (!$version && is_readable(base_path('blueprint.sh'))) {
            preg_match('/^VERSION=["\x27]?([^"\x27\s]+)/m',file_get_contents(base_path('blueprint.sh')),$m);$version=$m[1]??'';
        }
        $extensions=[];
        foreach (array_slice(glob($root.'/*',GLOB_ONLYDIR)?:[],0,200) as $dir) {
            $id=basename($dir);if ($id==='blueprint') continue;
            $row=['id'=>$id,'name'=>$id,'version'=>'Unknown','target'=>'Unknown','status'=>'unknown','detail'=>'No readable compatibility metadata.'];
            $file=realpath($dir.'/private/.store/conf.yml');$realRoot=realpath($root);
            if ($file && $realRoot && str_starts_with($file,$realRoot.DIRECTORY_SEPARATOR) && filesize($file)<=131072) {
                try {
                    $yaml=Yaml::parseFile($file);$info=$yaml['info']??[];
                    foreach (['name','version','target'] as $key) if (isset($info[$key]) && is_scalar($info[$key])) $row[$key]=substr((string)$info[$key],0,160);
                    $row['status']='unknown';
                    $row['label']='Unverified';
                    $row['detail']='Target metadata is unavailable. Runtime compatibility has not been tested.';
                    if ($installed && $version && $row['target'] !== 'Unknown') {
                        if ($row['target'] === $version) {
                            $row['status']='ok';$row['label']='Target matches';
                            $row['detail']='The declared framework target matches. This is not runtime verification.';
                        } else {
                            $row['label']='Different target';
                            $row['detail']='The addon declares a different Blueprint target. This metadata difference alone does not establish a fault or compatibility. Test the addon functions.';
                            if (preg_match('/^beta-(\d{4})-(0[1-9]|1[0-2])$/', $row['target'], $targetDate)
                                && preg_match('/^beta-(\d{4})-(0[1-9]|1[0-2])$/', $version, $frameworkDate)) {
                                if (strcmp($row['target'], $version) < 0) {
                                    $row['label']='Older target';
                                    $row['detail']='Declared for an older Blueprint release. Compatibility with this installed release is unverified; test the addon functions. This is not a detected runtime error.';
                                } else {
                                    $row['status']='warning';$row['label']='Newer target';
                                    $row['detail']='Declared for a newer Blueprint release. Review the publisher requirements before use.';
                                }
                            }
                        }
                    }
                } catch (\Throwable) { $row['status']='error';$row['label']='Metadata error';$row['detail']='Extension metadata could not be parsed.'; }
            }
            $row['target_detail']=$row['detail'];
            $row['target_label']=$row['label']??'Unverified';
            $row['target_error']=$row['status']==='error';
            $meta=null;
            $metadataFailed=false;
            try {
                $meta=app(\Pterodactyl\BlueprintFramework\Libraries\ExtensionLibrary\BlueprintBaseLibrary::class)->extensionMetadata($id);
            } catch (\Throwable $e) {
                $metadataFailed=true;
                report($e);
            }
            $update=ExtensionVersionStatus::compare($row['version'], $meta);
            $row['status']=['current'=>'ok','outdated'=>'warning','unknown'=>'unknown'][$update['state']]??'unknown';
            $row['label']=$update['label'];
            $row['latest']=$update['latest'];
            $row['detail']=$metadataFailed?'Blueprint version metadata could not be read. Check the panel log.':(
                $update['state']==='current'?'Installed version matches Blueprint’s cached publisher version.':(
                $update['state']==='outdated'?'A newer version is listed in Blueprint’s cached publisher metadata.':'No matching current publisher version could be verified. Check remote metadata settings and refresh Blueprint metadata.'));
            $extensions[]=$row;
        }
        return ['installed'=>$installed,'version'=>$version?:'Unknown','extensions'=>$extensions];
    }
}
