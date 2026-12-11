# Encode a folder of numbered PNG frames into an H.264 MP4 with Blender's built-in FFmpeg (no ffmpeg install needed).
#   blender -b --factory-startup --python tools/blender/cinematic/make_video.py -- <frames_dir> <out.mp4> [fps=24]
import bpy, os, sys
a = sys.argv[sys.argv.index('--') + 1:]
src, out = os.path.abspath(a[0]), os.path.abspath(a[1]); fps = int(a[2]) if len(a) > 2 else 24
files = sorted(f for f in os.listdir(src) if f.lower().endswith('.png') and os.path.getsize(os.path.join(src, f)) > 1024)
sc = bpy.context.scene
ed = sc.sequence_editor_create()
coll = ed.strips if hasattr(ed, 'strips') else ed.sequences
strip = coll.new_image('frames', os.path.join(src, files[0]), 1, 1)
for f in files[1:]: strip.elements.append(f)
sc.frame_start, sc.frame_end = 1, len(files)
img = bpy.data.images.load(os.path.join(src, files[0])); w, h = img.size
sc.render.resolution_x, sc.render.resolution_y, sc.render.resolution_percentage = w, h, 100
sc.render.fps = fps
sc.view_settings.view_transform = 'Standard'          # frames are already display-referred
try: sc.render.image_settings.media_type = 'VIDEO'      # Blender 5: video is a separate media type
except Exception: pass
sc.render.image_settings.file_format = 'FFMPEG'
sc.render.ffmpeg.format = 'MPEG4'; sc.render.ffmpeg.codec = 'H264'
sc.render.ffmpeg.constant_rate_factor = 'HIGH'; sc.render.ffmpeg.ffmpeg_preset = 'GOOD'
sc.render.filepath = out
before = set(os.listdir(os.path.dirname(out)))
bpy.ops.render.render(animation=True)
new = [f for f in os.listdir(os.path.dirname(out)) if f not in before and f.endswith('.mp4')]
if new and not os.path.exists(out): os.replace(os.path.join(os.path.dirname(out), new[0]), out)   # Blender adds the frame range
print('video:', out, len(files), 'frames', w, 'x', h, fps, 'fps')
