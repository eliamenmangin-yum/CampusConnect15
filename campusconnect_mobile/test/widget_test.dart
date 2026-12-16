import 'package:flutter_test/flutter_test.dart';
import 'package:campusconnect_mobile/main.dart';

void main() {
  testWidgets('CampusConnectApp smoke test', (WidgetTester tester) async {
    await tester.pumpWidget(const CampusConnectApp());
    expect(find.text('CampusConnect'), findsOneWidget);
    // Advance virtual clock past the splash Future.delayed
    await tester.pump(const Duration(milliseconds: 800));
  });
}
