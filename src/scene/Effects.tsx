// Post-processing: ambient occlusion, bloom for lamps / sun glow, AgX filmic tone mapping,
// gentle colour grade and vignette. Low quality mode skips the expensive passes.
import { EffectComposer, Bloom, ToneMapping, Vignette, N8AO, SMAA, BrightnessContrast, HueSaturation } from '@react-three/postprocessing';
import { ToneMappingMode } from 'postprocessing';
import { settings, off } from '../state.ts';

export function Effects() {
  return (
    <EffectComposer multisampling={settings.ultra && !off('msaa') ? 4 : 0} enableNormalPass={false}>
      {settings.ultra && !off('ao') ? <N8AO aoRadius={1.6} intensity={1.6} distanceFalloff={0.6} quality="medium" halfRes /> : <></>}
      <Bloom mipmapBlur intensity={0.55} luminanceThreshold={1.0} luminanceSmoothing={0.2} radius={0.7} />
      <ToneMapping mode={ToneMappingMode.AGX} />
      <HueSaturation saturation={0.06} />
      <BrightnessContrast contrast={0.06} />
      <Vignette offset={0.32} darkness={0.42} />
      {settings.ultra ? <></> : <SMAA />}
    </EffectComposer>
  );
}
