#!/bin/bash
# After the final render: grade (look B warm) -> website frames + phone focus -> MP4 for review.
#   bash tools/finish_step4.sh
set -e
cd "$(dirname "$0")/.."
SRC=cinematic/step4/final
n=$(find "$SRC" -name '*.png' -size +2k | wc -l | tr -d ' ')
[ "$n" -eq 360 ] || { echo "only $n/360 final frames - render not finished"; exit 1; }
python3 tools/grade_frames.py warm "$SRC"                                   # -> cinematic/step4/final_warm
python3 tools/make_web_frames.py cinematic/step4/final_warm --label final   # -> public/frames
python3 tools/frame_focus.py "$SRC"                                         # phone crop follows the truck
/Applications/Blender.app/Contents/MacOS/Blender -b --factory-startup --python tools/blender/cinematic/make_video.py -- \
  cinematic/step4/final_warm cinematic/step4/BAAZ_cinematic_final.mp4 24 | grep -E "video:|Traceback"
echo "done: public/frames (website) + cinematic/step4/BAAZ_cinematic_final.mp4"
