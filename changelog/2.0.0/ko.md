---
status: published
version: 2.0.0
date: 2026-12-26
title: SDK 2.0 앱 생성과 검사
description: 새 앱의 SDK를 선택하고 기존 앱의 소스와 테스트 대역을 점검하세요.
---

SDK 2.0 앱은 `--with-filament` 없이 리소스를 생성하세요. Core는 앱의 Filament 클래스를 등록하지 않습니다. 기존 1.x 앱은 이전 옵션을 유지합니다.

## 새 앱의 SDK 선택

앱 외부에 Devtools와 Laravel SDK 2를 함께 설치하세요. CLI 2와 Devtools 2는 새 앱의 Laravel과 React 요구 버전을 기본으로 `^2.0`으로 설정합니다. 1.x 앱이 필요하면 `nexia create app`에 `--sdk 1`을 지정하세요. 기존 앱 버전은 유지합니다. 폐기 심벌 검사는 `tests/`, `integration/`을 포함한 PHP 코드와 `resources/js`를 확인합니다.

생성한 컨트롤러는 목록 권한을 한 번 판정하고 각 행 처리 후 요청의 법인 문맥을 복원합니다. 권한 검사에서 예외가 발생해도 복원합니다. 생성기가 기존 코드를 덮어쓰지 않으므로 기존 컨트롤러는 별도로 확인하세요.
[App 패키지 만들기](https://developers.nexia.to/ko/docs/building-apps-create-an-app) · [생성기](https://github.com/nexia-cloud-os/devtools/blob/main/src/Commands/MakePackageApp.php)

2.0 앱의 `nexia check`는 PHP와 React SDK의 세대 불일치와 이전 가져오기 경로를 검사합니다. 생성 앱의 CI에서 `npm run typecheck`를 실행합니다.

전자서명 공급자 생성 코드가 공통 `DocumentData` 타입을 사용합니다. 기존 공급자는 Laravel SDK 2.0 적용 전에 가져오기 경로와 타입을 변경하세요. 소스 키·버전·용도·권한 검사는 유지합니다. [전자서명 가이드](https://developers.nexia.to/ko/docs/platform-extensions-electronic-signature)에서 예제를 확인하세요.
