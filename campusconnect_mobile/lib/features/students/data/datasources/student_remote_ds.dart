import 'package:dio/dio.dart';
import '../../../../core/constants/api_constants.dart';
import '../../../../core/network/dio_client.dart';
import '../models/student_model.dart';

class StudentRemoteDataSource {
  final Dio _dio = DioClient().dio;

  Future<Map<String, dynamic>> getStudents({
    int page = 1,
    String? search,
  }) async {
    try {
      final response = await _dio.get(
        ApiConstants.students,
        queryParameters: {
          'page': page,
          'per_page': ApiConstants.defaultPerPage,
          if (search != null && search.isNotEmpty) 'search': search,
        },
      );
      final data = response.data as Map<String, dynamic>;
      final items = (data['data'] as List)
          .map((e) => StudentModel.fromJson(e as Map<String, dynamic>))
          .toList();
      final meta = data['meta'] as Map<String, dynamic>?;
      return {
        'students': items,
        'total': (meta?['total'] ?? data['total'] ?? items.length) as int,
        'last_page': (meta?['last_page'] ?? data['last_page'] ?? 1) as int,
      };
    } on DioException catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<StudentModel> getStudent(int id) async {
    try {
      final response = await _dio.get(ApiConstants.student(id));
      final body = response.data as Map<String, dynamic>;
      final raw = body.containsKey('data') && body['data'] is Map<String, dynamic>
          ? body['data'] as Map<String, dynamic>
          : body;
      return StudentModel.fromJson(raw);
    } on DioException catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<StudentModel> createStudent(Map<String, dynamic> data) async {
    try {
      final response = await _dio.post(ApiConstants.students, data: data);
      return StudentModel.fromJson(response.data['data'] as Map<String, dynamic>);
    } on DioException catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<StudentModel> updateStudent(int id, Map<String, dynamic> data) async {
    try {
      final response = await _dio.put(ApiConstants.student(id), data: data);
      return StudentModel.fromJson(response.data['data'] as Map<String, dynamic>);
    } on DioException catch (e) {
      throw DioClient.mapError(e);
    }
  }

  Future<void> deleteStudent(int id) async {
    try {
      await _dio.delete(ApiConstants.student(id));
    } on DioException catch (e) {
      throw DioClient.mapError(e);
    }
  }
}
